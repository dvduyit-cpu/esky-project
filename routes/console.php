<?php

use App\Models\PrivateRecord;
use App\Models\User;
use App\Support\PersonalData;
use App\Support\PrivateFiles;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('security:encrypt-files', function () {
    $disk = Storage::disk('local');
    $count = 0;
    PrivateRecord::forTable('application_documents')->where('encrypted', false)
        ->chunkById(50, function ($documents) use ($disk, &$count) {
            foreach ($documents as $document) {
                $old = $document->path;
                if (! preg_match('#^applications/[a-zA-Z0-9._-]+$#D', $old) || ! $disk->exists($old)) {
                    throw new RuntimeException('Legacy file is missing or has an invalid path. Conversion stopped.');
                }
                $new = PrivateFiles::store($disk->get($old));
                try {
                    $document->path = $new;
                    $document->encrypted = true;
                    $document->save();
                } catch (Throwable $exception) {
                    $disk->delete($new);
                    throw $exception;
                }
                if (! $disk->delete($old)) {
                    throw new RuntimeException('Encrypted file saved, but legacy file cleanup failed.');
                }
                $count++;
            }
        });
    $this->info("Encrypted {$count} legacy files.");
})->purpose('Encrypt legacy application uploads without changing APP_KEY');

Artisan::command('esky:admin', function () {
    $name = $this->ask('Họ tên quản trị viên');
    $email = mb_strtolower(trim($this->ask('Email')));
    $password = $this->secret('Mật khẩu (ít nhất 12 ký tự, chữ hoa, chữ thường, số và ký tự đặc biệt)');
    $confirmation = $this->secret('Nhập lại mật khẩu');
    $validator = Validator::make(
        ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
        ['name' => 'required|string|max:150', 'email' => 'required|email|max:190',
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()]]
    );
    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }
    if (User::where('email_hash', PersonalData::index('email', $email))->exists()) {
        $this->error('Email đã tồn tại. Không thay đổi tài khoản hiện có.');

        return 1;
    }
    $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
    $user->role = 'admin';
    $user->save();
    $this->info('Đã tạo tài khoản quản trị.');
})->purpose('Create an administrator with a strong password, without putting it in shell history');
