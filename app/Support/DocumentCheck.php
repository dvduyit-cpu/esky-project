<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class DocumentCheck
{
    public function read(UploadedFile $image, array $entered): array
    {
        if (! is_file(base_path('node_modules/tesseract.js/package.json'))) {
            return $this->unavailable();
        }
        // Reject decompression bombs before launching the OCR worker.
        $size = @getimagesize($image->getRealPath());
        if (! $size || $size[0] * $size[1] > 20000000 || min($size[0], $size[1]) < 200) {
            return ['status' => 'unreadable', 'checks' => [], 'message' => 'Ảnh quá nhỏ hoặc kích thước quá lớn. Hãy dùng ảnh rõ nét dưới 20 megapixel.'];
        }
        // Laragon/PHP may export an OpenSSL config incompatible with Node's bundled OpenSSL.
        $process = new Process([config('documents.node_binary'), '--openssl-config='.base_path('config/ocr-openssl.cnf'), base_path('scripts/ocr.mjs'), $image->getRealPath()], base_path(),
            ['OPENSSL_CONF' => false, 'OPENSSL_MODULES' => false, 'OPENSSL_ENGINES' => false, 'NODE_OPTIONS' => false]
            + (PHP_OS_FAMILY === 'Windows' ? ['SystemRoot' => getenv('SystemRoot') ?: 'C:\\Windows', 'WINDIR' => getenv('WINDIR') ?: 'C:\\Windows'] : []));
        $process->setTimeout(config('documents.timeout'));
        $lock = Cache::lock('document-ocr-worker', 60);
        if (! $lock->get()) {
            return $this->unavailable();
        }
        try {
            $process->run();
            if (! $process->isSuccessful()) {
                Log::channel('security')->warning('ocr_unavailable', ['stage' => 'worker', 'exit_code' => $process->getExitCode()]);

                return $this->unavailable();
            }
            $data = json_decode($process->getOutput(), true, 8, JSON_THROW_ON_ERROR);

            return $this->compare($data['text'] ?? '', (float) ($data['confidence'] ?? 0), $entered);
        } catch (\Throwable $exception) {
            // Never log OCR output, names, identity numbers or document contents.
            Log::channel('security')->warning('ocr_unavailable', ['stage' => 'process', 'exception' => get_class($exception)]);

            return $this->unavailable();
        } finally {
            $lock->release();
        }
    }

    public function compare(string $text, float $confidence, array $entered): array
    {
        $normalized = self::normalize($text);
        $lines = array_values(array_filter(array_map([self::class, 'normalize'], preg_split('/\R/u', $text))));
        $name = self::normalize($entered['name']);
        // Restrict matching to a complete line or a labelled name, avoiding substring matches.
        $nameMatch = in_array($name, $lines, true) || (bool) preg_match('/(?:HO VA TEN|FULL NAME)\s*:?\s*'.preg_quote($name, '/').'(?:\s*(?:\n|$))/u', implode("\n", $lines));
        preg_match_all('/(?<!\d)\d{12}(?!\d)/', $text, $ids);
        preg_match_all('/(?<!\d)(\d{1,2})[\/\.\-](\d{1,2})[\/\.\-](\d{4})(?!\d)/', $text, $dates, PREG_SET_ORDER);
        $dateValues = array_map(fn ($m) => sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]), $dates);
        $clear = $confidence >= config('documents.min_confidence');
        $checks = [
            'name' => $clear && $nameMatch ? 'matched' : 'unreadable',
            'birth_date' => ! $clear || ! $dateValues ? 'unreadable' : (in_array($entered['birth_date'], $dateValues, true) ? 'matched' : 'mismatch'),
            'identity' => ! $clear || ! $ids[0] ? 'unreadable' : (in_array($entered['identity'], $ids[0], true) ? 'matched' : 'mismatch'),
        ];
        $status = in_array('mismatch', $checks, true) ? 'mismatch' : (count(array_filter($checks, fn ($v) => $v === 'matched')) === 3 ? 'matched' : 'unreadable');

        return ['status' => $status, 'checks' => $checks, 'confidence' => round($confidence),
            'message' => $status === 'matched' ? 'Văn bản OCR khớp 3 thông tin đã nhập. Nhân viên vẫn cần kiểm tra giấy tờ.' : 'Chưa đối chiếu được đầy đủ. Hãy kiểm tra thông tin, chụp lại hoặc gửi nhân viên duyệt thủ công.'];
    }

    public static function normalize(string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', preg_replace('/[^A-Z0-9\s:]/', ' ', strtoupper(Str::ascii($value)))));
    }

    public function unavailable(): array
    {
        return ['status' => 'unavailable', 'checks' => [], 'message' => 'Chưa đọc được giấy tờ tự động. Hồ sơ có thể gửi để nhân viên kiểm tra thủ công.'];
    }
}
