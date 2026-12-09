<?php

namespace App\Http\Controllers;

use App\Models\PrivateRecord;
use App\Support\BasicComputingCourse;
use App\Support\DocumentCheck;
use App\Support\PersonalData;
use App\Support\PrivateFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\TemplateProcessor;

class PortalController extends Controller
{
    private function view($page, $data = [])
    {
        return view('portal', ['page' => $page] + $data);
    }

    private function published($table)
    {
        return DB::table($table)->where('published', true);
    }

    private function openExams()
    {
        return $this->published('exam_sessions')->whereDate('deadline', '>=', today())->whereDate('exam_date', '>=', today());
    }

    private function insert($table, $data)
    {
        if (isset(PersonalData::FIELDS[$table])) {
            $record = PrivateRecord::forTable($table);
            $record->fill($data);
            $record->save();

            return $record->id;
        }

        return DB::table($table)->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
    }

    private function phone($phone)
    {
        return preg_replace('/[^0-9]/', '', $phone);
    }

    public function home()
    {
        return $this->view('home', ['courses' => $this->published('courses')->latest()->limit(6)->get(), 'exams' => $this->openExams()->orderBy('exam_date')->limit(4)->get(), 'posts' => $this->published('posts')->latest()->limit(3)->get()]);
    }

    public function courses()
    {
        return $this->view('courses', ['courses' => $this->published('courses')->get()]);
    }

    public function course($id)
    {
        return $this->view('course', ['item' => $this->published('courses')->find($id) ?? abort(404)]);
    }

    public function news()
    {
        return $this->view('news', ['posts' => $this->published('posts')->latest()->get()]);
    }

    public function post($id)
    {
        return $this->view('post', ['item' => $this->published('posts')->find($id) ?? abort(404)]);
    }

    public function exams(Request $r)
    {
        $month = $r->input('month', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = now()->format('Y-m');
        }

        return $this->view('exams', ['month' => $month, 'exams' => $this->published('exam_sessions')->whereYear('exam_date', substr($month, 0, 4))->whereMonth('exam_date', substr($month, 5, 2))->orderBy('exam_date')->get()]);
    }

    public function register()
    {
        return $this->view('register', ['courses' => $this->published('courses')->get()]);
    }

    public function contact()
    {
        return $this->register();
    }

    public function saveRegistration(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:150', 'phone' => 'required|regex:/^[0-9]{10,11}$/',
            'email' => 'nullable|email|max:190', 'course_id' => 'nullable|integer|exists:courses,id',
            'message' => 'nullable|string|max:3000', 'registration_kind' => 'nullable|in:enrollment,consultation',
            'study_schedule' => 'nullable|in:246,357', 'consent' => 'accepted']);
        $d['registration_kind'] = $d['registration_kind'] ?? 'consultation';
        $course = empty($d['course_id']) ? null : $this->published('courses')->find($d['course_id']);
        if (! empty($d['course_id']) && ! $course) {
            abort(422);
        }
        if ($d['registration_kind'] === 'enrollment') {
            Validator::make($d, ['course_id' => 'required'], ['course_id.required' => 'Vui lòng chọn khóa học đăng ký.'])->validate();
            if ($course->title === BasicComputingCourse::TITLE) {
                Validator::make($d, ['study_schedule' => 'required|in:246,357'], ['study_schedule.required' => 'Vui lòng chọn lịch học 2–4–6 hoặc 3–5–7.'])->validate();
            }
        }
        unset($d['consent']);
        $this->insert('registrations', $d);

        return back()->with('success', $d['registration_kind'] === 'enrollment'
            ? 'Đã tiếp nhận đăng ký khóa học. Trung tâm sẽ liên hệ xác nhận lịch học và học phí.'
            : 'Đã gửi yêu cầu tư vấn. Trung tâm sẽ liên hệ với bạn.');
    }

    public function apply()
    {
        return $this->view('apply', ['exams' => $this->openExams()->orderBy('exam_date')->get()]);
    }

    public function checkDocument(Request $r, DocumentCheck $checker)
    {
        $data = $r->validate(['name' => 'required|string|max:150', 'birth_date' => 'required|date_format:Y-m-d|before:today',
            'identity' => 'required|digits:12', 'identity_front' => 'required|image|mimes:jpg,jpeg,png|max:5120', 'consent' => 'accepted']);
        $file = $r->file('identity_front');
        $report = $checker->read($file, $data);
        $token = Str::random(48);
        $r->session()->put('document_check', ['token' => $token, 'digest' => hash_file('sha256', $file->getRealPath()),
            'fields' => $this->documentFields($data), 'report' => $report, 'expires' => now()->addMinutes(15)->timestamp]);

        return response()->json($report + ['token' => $token])->header('Cache-Control', 'no-store, private');
    }

    private function documentFields(array $data): string
    {
        return hash('sha256', json_encode([$data['name'], $data['birth_date'], $data['identity'] ?? null], JSON_UNESCAPED_UNICODE));
    }

    public function saveApplication(Request $r, DocumentCheck $checker)
    {
        $d = $r->validate(['name' => 'required|string|max:150', 'phone' => 'required|regex:/^[0-9]{10,11}$/',
            'email' => 'nullable|email|max:190', 'birth_date' => 'required|date_format:Y-m-d|before:today',
            'birth_place' => 'required|string|max:200', 'identity' => 'required_unless:document_kind,birth_certificate|nullable|digits:12',
            'address' => 'nullable|string|max:500', 'exam_session_id' => 'required|integer',
            'document_kind' => 'required|in:can_cuoc,cccd,birth_certificate',
            'identity_front' => 'required_unless:document_kind,birth_certificate|nullable|image|mimes:jpg,jpeg,png|max:5120',
            'identity_back' => 'required_unless:document_kind,birth_certificate|nullable|image|mimes:jpg,jpeg,png|max:5120',
            'birth_certificate' => 'required_if:document_kind,birth_certificate|nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'verification_token' => 'nullable|string|max:100', 'manual_review' => 'sometimes|accepted', 'consent' => 'accepted']);
        abort_unless($this->openExams()->find($d['exam_session_id']), 422, 'Kỳ thi đã đóng đăng ký.');
        $files = [];
        foreach (['identity_front', 'identity_back', 'birth_certificate'] as $type) {
            if ($r->hasFile($type)) {
                $files[$type] = $r->file($type);
            }
        }
        $report = ['status' => 'manual', 'checks' => [], 'message' => 'Giấy khai sinh cần nhân viên đối chiếu thủ công.'];
        if ($d['document_kind'] !== 'birth_certificate') {
            $receipt = $r->session()->get('document_check');
            $valid = $receipt && ($receipt['expires'] ?? 0) > now()->timestamp
                && hash_equals($receipt['token'], (string) ($d['verification_token'] ?? ''))
                && hash_equals($receipt['digest'], hash_file('sha256', $files['identity_front']->getRealPath()))
                && hash_equals($receipt['fields'], $this->documentFields($d));
            $report = $valid ? $receipt['report'] : $checker->read($files['identity_front'], $d);
            if ($report['status'] !== 'matched' && ! $r->boolean('manual_review')) {
                throw ValidationException::withMessages(['manual_review' => 'Thông tin chưa được đối chiếu đầy đủ. Hãy chụp lại hoặc chọn gửi nhân viên kiểm tra thủ công.']);
            }
        }
        foreach (['identity_front', 'identity_back', 'birth_certificate', 'consent', 'verification_token', 'manual_review'] as $field) {
            unset($d[$field]);
        }
        $d['identity'] = empty($d['identity']) ? null : $d['identity'];
        $d['verification'] = json_encode($report + ['checked_at' => now()->toIso8601String()], JSON_UNESCAPED_UNICODE);
        $d['code'] = 'HS-'.Str::upper(Str::random(20));
        $paths = [];
        try {
            DB::transaction(function () use ($d, $files, &$paths) {
                $exam = $this->openExams()->lockForUpdate()->find($d['exam_session_id']);
                abort_unless($exam, 422, 'Kỳ thi đã đóng đăng ký.');
                $id = $this->insert('exam_applications', $d);
                foreach ($files as $type => $file) {
                    $path = PrivateFiles::store(file_get_contents($file->getRealPath()));
                    $paths[] = $path;
                    $this->insert('application_documents', ['exam_application_id' => $id, 'path' => $path,
                        'name' => basename(str_replace('\\', '/', $file->getClientOriginalName())), 'encrypted' => true, 'document_type' => $type]);
                }
                $this->insert('application_histories', ['exam_application_id' => $id, 'status' => 'Mới tiếp nhận']);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($paths);
            throw $exception;
        }
        $r->session()->forget('document_check');

        return back()->with('success', 'Đã nộp hồ sơ. Hãy lưu mã bảo mật: '.$d['code']);
    }

    public function lookup()
    {
        return $this->view('lookup');
    }

    public function findApplication(Request $r)
    {
        $d = $r->validate(['phone' => 'required|regex:/^[0-9]{10,11}$/', 'code' => 'required|string|max:40']);
        $item = PrivateRecord::forTable('exam_applications')->where('phone_hash', PersonalData::index('phone', $d['phone']))->where('code_hash', PersonalData::index('code', strtoupper(trim($d['code']))))->first();

        return $this->view('lookup', ['result' => $item, 'searched' => true]);
    }

    public function login()
    {
        return $this->view('login');
    }

    public function authenticate(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required|string|max:1024']);
        if (! Auth::attempt(['email_hash' => PersonalData::index('email', mb_strtolower(trim($d['email']))), 'password' => $d['password']])) {
            return back()->withErrors(['email' => 'Thông tin đăng nhập không đúng.']);
        }if (! in_array(Auth::user()->role, ['admin', 'consultant', 'academic', 'editor'])) {
            Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();

            return back()->withErrors(['email' => 'Tài khoản chưa được cấp quyền.']);
        }$r->session()->regenerate();

        return redirect('/admin');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    }

    private function staff($type)
    {
        $role = Auth::user()->role ?? '';
        abort_unless($role === 'admin' || ($role === 'consultant' && in_array($type, ['registrations'])) || ($role === 'academic' && in_array($type, ['exam_applications', 'exam_sessions'])) || ($role === 'editor' && in_array($type, ['courses', 'posts'])), 403);
    }

    private function types()
    {
        return ['courses' => 'Khóa học', 'posts' => 'Tin tức', 'exam_sessions' => 'Kỳ thi', 'registrations' => 'Tư vấn', 'exam_applications' => 'Hồ sơ thi'];
    }

    private function rules($type)
    {
        return match ($type) {
            'courses' => ['title' => 'required|string|max:200', 'description' => 'required|string|max:30000', 'category' => 'required|string|max:100', 'duration' => 'nullable|string|max:100', 'fee' => 'nullable|string|max:100', 'published' => 'required|boolean'],'posts' => ['title' => 'required|string|max:200', 'body' => 'required|string|max:30000', 'published' => 'required|boolean'],'exam_sessions' => ['title' => 'required|string|max:200', 'level' => 'required|in:Cơ bản,Nâng cao', 'exam_date' => 'required|date', 'deadline' => 'required|date|before_or_equal:exam_date', 'location' => 'required|string|max:200', 'published' => 'required|boolean'],'registrations' => ['status' => 'required|in:Mới đăng ký,Đang tư vấn,Hẹn liên hệ lại,Đã đăng ký học,Chưa có nhu cầu', 'note' => 'nullable|string|max:3000'],'exam_applications' => ['status' => 'required|in:Mới tiếp nhận,Đang kiểm tra,Yêu cầu bổ sung,Hồ sơ hợp lệ,Đã xếp lịch thi,Đã dự thi,Có kết quả,Đã cấp chứng chỉ,Đã trả chứng chỉ,Đã hủy', 'note' => 'nullable|string|max:3000'],default => abort(404)
        };
    }

    public function admin()
    {
        abort_unless(in_array(Auth::user()->role, ['admin', 'consultant', 'academic', 'editor']), 403);

        return $this->view('admin', ['types' => $this->types()]);
    }

    public function manage(Request $r, $type)
    {
        $this->staff($type);
        $r->validate(['phone' => 'nullable|string|max:30']);
        $rules = $this->rules($type);
        $q = isset(PersonalData::FIELDS[$type]) ? PrivateRecord::forTable($type)->latest() : DB::table($type)->latest();
        if (in_array($type, ['registrations', 'exam_applications']) && $r->filled('phone')) {
            $q->where('phone_hash', PersonalData::index('phone', $this->phone($r->input('phone'))));
        }$rows = $q->paginate(15)->withQueryString();
        $docs = $type === 'exam_applications' ? PrivateRecord::forTable('application_documents')->whereIn('exam_application_id', $rows->pluck('id'))->get()->groupBy('exam_application_id') : collect();

        return $this->view('manage', ['type' => $type, 'title' => $this->types()[$type], 'rows' => $rows, 'fields' => array_keys($rules), 'docs' => $docs]);
    }

    public function saveAdmin(Request $r, $type)
    {
        $this->staff($type);
        abort_unless(in_array($type, ['courses', 'posts', 'exam_sessions']), 403);
        $this->insert($type, $r->validate($this->rules($type)));

        return back()->with('success', 'Đã tạo dữ liệu.');
    }

    public function updateAdmin(Request $r, $type, $id)
    {
        $this->staff($type);
        $d = $r->validate($this->rules($type));
        DB::transaction(function () use ($type, $id, $d) {
            abort_unless(DB::table($type)->lockForUpdate()->find($id), 404);
            if (isset(PersonalData::FIELDS[$type])) {
                $record = PrivateRecord::forTable($type)->findOrFail($id);
                $record->fill($d);
                $record->save();
            } else {
                DB::table($type)->where('id', $id)->update($d + ['updated_at' => now()]);
            }if ($type === 'exam_applications') {
                $this->insert('application_histories', ['exam_application_id' => $id, 'status' => $d['status'], 'note' => $d['note'] ?? null, 'user_id' => Auth::id()]);
            }
        });

        return back()->with('success', 'Đã cập nhật.');
    }

    public function download($id)
    {
        $this->staff('exam_applications');
        $d = PrivateRecord::forTable('application_documents')->find($id) ?? abort(404);
        abort_unless($d->encrypted, 503, 'Tệp đang chờ chuyển đổi bảo mật.');
        $content = PrivateFiles::read($d->path);

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, $d->name, ['Content-Type' => 'application/octet-stream', 'Cache-Control' => 'no-store, private']);
    }

    public function export($id)
    {
        $this->staff('exam_applications');
        $a = PrivateRecord::forTable('exam_applications')->find($id) ?? abort(404);
        $exam = DB::table('exam_sessions')->find($a->exam_session_id);
        $template = storage_path('app/private/templates/phieu.docx');
        abort_unless(is_file($template), 503, 'Chưa có mẫu Word.');
        $directory = storage_path('app/private/exports/'.Str::uuid());
        if (! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new \RuntimeException('Unable to create private export directory');
        }
        $previousTemp = Settings::getTempDir();
        try {
            Settings::setTempDir($directory);
            Settings::setOutputEscapingEnabled(true);
            $p = new TemplateProcessor($template);
            $p->setValues(['ho_ten' => $a->name, 'ngay_sinh' => date('d/m/Y', strtotime($a->birth_date)), 'noi_sinh' => $a->birth_place, 'cccd' => $a->identity ?? '', 'so_dien_thoai' => $a->phone, 'dia_chi' => $a->address ?? '', 'loai_chung_chi' => $exam->level, 'ky_thi' => $exam->title, 'ma_ho_so' => $a->code, 'ngay_dang_ky' => date('d/m/Y', strtotime($a->created_at))]);
            $content = file_get_contents($p->save());
            if ($content === false) {
                throw new \RuntimeException('Unable to read export');
            }
        } finally {
            unset($p);
            Settings::setTempDir($previousTemp);
            foreach (glob($directory.'/*') as $temporary) {
                unlink($temporary);
            }
            rmdir($directory);
        }

        return response()->streamDownload(function () use ($content) {
            echo $content;
        },
            'ho-so-'.$a->id.'.docx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'Cache-Control' => 'no-store, private']);
    }

    public function exportList()
    {
        $this->staff('exam_applications');

        return response()->streamDownload(function () {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, ['Mã hồ sơ', 'Họ tên', 'SĐT', 'Ngày sinh', 'Kỳ thi', 'Trạng thái'], ',', '"', '');
            foreach (PrivateRecord::forTable('exam_applications')->orderBy('id')->cursor() as $a) {
                $values = [$a->code, $a->name, $a->phone, $a->birth_date, $a->exam_session_id, $a->status];
                $values = array_map(fn ($v) => preg_match('/^[=+\-@\t\r\n]/u', (string) $v) ? "'".$v : $v, $values);
                fputcsv($f, $values, ',', '"', '');
            }fclose($f);
        }, 'danh-sach.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
