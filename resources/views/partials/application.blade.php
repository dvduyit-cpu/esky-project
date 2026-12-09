<div class="page-heading"><div class="eyebrow">HỒ SƠ TRỰC TUYẾN</div><h1>Sẵn sàng cho<br><span>kỳ thi của bạn.</span></h1><p>Điền thông tin, tải giấy tờ và kiểm tra trước khi gửi. Đăng ký dự thi độc lập với đăng ký khóa học.</p></div>
<div class="application-layout">
    <aside class="application-guide"><span class="guide-icon">▤</span><h2>Chuẩn bị trước khi nộp</h2><ol><li>Thông tin đúng theo giấy tờ.</li><li>Ảnh mặt trước và mặt sau căn cước/CCCD; hoặc giấy khai sinh nếu chưa có căn cước.</li><li>Ảnh rõ chữ, đủ bốn góc, không chói sáng.</li></ol><p>Mỗi tệp tối đa 5 MB. Căn cước dùng ảnh JPG/PNG; giấy khai sinh chấp nhận thêm PDF.</p><div class="privacy-note">✓ Hồ sơ được mã hóa khi lưu. Chỉ nhân viên được phân quyền có thể xem và tải.</div><p class="small-note">OCR chỉ đối chiếu nội dung chữ, không xác thực giấy tờ thật/giả hay danh tính người cầm giấy tờ.</p></aside>
    <section class="formbox application-form">
        @if($exams->isEmpty())<div class="notice">Hiện chưa có kỳ thi mở đăng ký. Bạn có thể xem biểu mẫu và chuẩn bị giấy tờ; chức năng gửi hồ sơ sẽ mở khi trung tâm công bố kỳ thi.</div>@endif
        <form method="post" action="/nop-ho-so" enctype="multipart/form-data" id="application-form">
            @csrf
            <input type="hidden" name="verification_token" id="verification-token">
            <div class="form-step"><span>01</span><div><h2>Thông tin dự thi</h2><p>Nhập thông tin theo giấy tờ bạn sử dụng.</p></div></div>
            <label>Kỳ thi <span class="required">*</span><select name="exam_session_id" required><option value="">{{ $exams->isEmpty() ? 'Chưa có kỳ thi mở đăng ký' : 'Chọn kỳ thi' }}</option>@foreach($exams as $exam)<option value="{{ $exam->id }}" @selected(old('exam_session_id', request('exam')) == $exam->id)>{{ $exam->title }} · {{ $exam->level }} · {{ date('d/m/Y', strtotime($exam->exam_date)) }}</option>@endforeach</select></label>
            <div class="form-grid">
                <label>Họ và tên <span class="required">*</span><input name="name" id="app-name" autocomplete="name" maxlength="150" value="{{ old('name') }}" required></label>
                <label>Ngày sinh <span class="required">*</span><input name="birth_date" id="app-birth-date" type="date" max="{{ today()->subDay()->toDateString() }}" value="{{ old('birth_date') }}" required></label>
                <label>Số điện thoại <span class="required">*</span><input name="phone" type="tel" inputmode="numeric" autocomplete="tel" pattern="[0-9]{10,11}" value="{{ old('phone') }}" required></label>
                <label>Email<input name="email" type="email" autocomplete="email" maxlength="190" value="{{ old('email') }}"></label>
            </div>
            <label>Nơi sinh <span class="required">*</span><input name="birth_place" maxlength="200" value="{{ old('birth_place') }}" required></label>
            <label>Địa chỉ liên hệ<input name="address" autocomplete="street-address" maxlength="500" value="{{ old('address') }}"></label>
            <div class="form-step"><span>02</span><div><h2>Giấy tờ đính kèm</h2><p>Tải ảnh có sẵn hoặc mở camera để chụp.</p></div></div>
            <label>Loại giấy tờ<select name="document_kind" id="document-kind"><option value="can_cuoc" @selected(old('document_kind') === 'can_cuoc')>Thẻ căn cước</option><option value="cccd" @selected(old('document_kind') === 'cccd')>Căn cước công dân (CCCD)</option><option value="birth_certificate" @selected(old('document_kind') === 'birth_certificate')>Giấy khai sinh — chưa có căn cước</option></select></label>
            <div id="identity-fields">
                <label>Số căn cước / CCCD <span class="required">*</span><input name="identity" id="app-identity" inputmode="numeric" pattern="[0-9]{12}" minlength="12" maxlength="12" autocomplete="off" placeholder="Nhập đủ 12 chữ số" required></label>
                <div class="upload-grid">@foreach(['identity_front' => 'Mặt trước căn cước', 'identity_back' => 'Mặt sau căn cước'] as $key => $label)
                <div class="upload-tile"><label for="{{ $key }}">{{ $label }} <span class="required">*</span></label><div class="upload-preview" id="preview-{{ $key }}"><span aria-hidden="true">▧</span><small>Đủ bốn góc · rõ thông tin</small></div><input type="file" id="{{ $key }}" name="{{ $key }}" accept="image/jpeg,image/png" required><button type="button" class="button secondary camera-open" data-target="{{ $key }}">Mở camera chụp ảnh</button></div>
                @endforeach</div>
            </div>
            <div class="upload-tile birth-upload"><label for="birth_certificate">Giấy khai sinh <span id="birth-required">(bổ sung nếu cần)</span></label><div class="upload-preview" id="preview-birth_certificate"><span aria-hidden="true">▤</span><small>Ảnh hoặc PDF, tối đa 5 MB</small></div><input type="file" id="birth_certificate" name="birth_certificate" accept="image/jpeg,image/png,application/pdf"><button type="button" class="button secondary camera-open" data-target="birth_certificate">Chụp giấy khai sinh</button></div>
            <div class="form-step"><span>03</span><div><h2>Đối chiếu & gửi hồ sơ</h2><p>Kiểm tra họ tên, ngày sinh và số căn cước với mặt trước.</p></div></div>
            <label class="check"><input type="checkbox" id="app-consent" name="consent" value="1" required> Tôi đồng ý để trung tâm xử lý giấy tờ và thông tin đã cung cấp nhằm đối chiếu, tiếp nhận và quản lý hồ sơ dự thi.</label>
            <div id="identity-check-panel"><button type="button" class="button secondary" id="check-document">Đối chiếu với căn cước</button><div id="document-check-result" class="check-result" role="status" aria-live="polite">Chưa thực hiện đối chiếu.</div><label class="check"><input type="checkbox" name="manual_review" value="1" id="manual-review" @checked(old('manual_review'))> Nếu chưa đọc được hoặc có thông tin chưa khớp, tôi đã kiểm tra lại và muốn gửi nhân viên đối chiếu thủ công.</label></div>
            <p id="birth-review-note" class="notice" hidden>Giấy khai sinh được gửi để nhân viên kiểm tra thủ công. Không áp dụng đối chiếu số căn cước tự động.</p>
            <button type="submit" @disabled($exams->isEmpty())>Gửi hồ sơ dự thi <span aria-hidden="true">↗</span></button>
            <p class="form-footnote">Sau khi gửi, hãy lưu mã hồ sơ để <a href="/tra-cuu-ho-so">tra cứu trạng thái</a>.</p>
        </form>
    </section>
</div>
<dialog id="document-camera" aria-labelledby="camera-title">
    <div class="camera-heading"><h2 id="camera-title">Chụp giấy tờ</h2><button type="button" id="camera-close" class="icon-button" aria-label="Đóng camera">×</button></div>
    <p>Đặt giấy tờ trên nền tối, đủ sáng. Chỉ bật nút chụp khi phát hiện đủ bốn góc trong khung và ảnh ổn định.</p>
    <video id="camera-video" muted autoplay playsinline hidden></video>
    <canvas id="camera-canvas" width="640" height="480" aria-label="Hình ảnh camera và khung căn chỉnh"></canvas>
    <p id="camera-status" role="status" aria-live="polite">Đang chuẩn bị camera…</p>
    <button type="button" id="camera-capture" disabled>Chụp ảnh vào hồ sơ</button>
    <p class="small-note">Phát hiện khung chỉ hỗ trợ chụp rõ giấy tờ, không xác thực giấy tờ thật/giả. Camera cần HTTPS hoặc localhost.</p>
</dialog>
<script src="{{ asset('documents.js') }}?v={{ filemtime(public_path('documents.js')) }}" defer></script>
