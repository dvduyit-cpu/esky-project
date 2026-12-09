@php $consultation = request()->is('lien-he'); @endphp
<section class="formbox enrollment-form">
    <div class="eyebrow">{{ $consultation ? 'KẾT NỐI VỚI E-SKY' : 'BẮT ĐẦU HÀNH TRÌNH HỌC TẬP' }}</div>
    <h1>{{ $consultation ? 'Liên hệ tư vấn' : 'Đăng ký khóa học' }}</h1>
    <p>{{ $consultation ? 'Để lại thông tin để trung tâm giải đáp thắc mắc của bạn.' : 'Chọn khóa học và lịch học mong muốn. Trung tâm sẽ liên hệ xác nhận đăng ký, học phí và thông tin lớp.' }}</p>
    <form method="post" action="/dang-ky" id="enrollment-form">
        @csrf
        <input type="hidden" name="registration_kind" value="{{ $consultation ? 'consultation' : 'enrollment' }}">
        <div class="form-grid"><label>Họ và tên <span class="required">*</span><input name="name" autocomplete="name" maxlength="150" value="{{ old('name') }}" required></label><label>Số điện thoại <span class="required">*</span><input name="phone" type="tel" autocomplete="tel" inputmode="numeric" pattern="[0-9]{10,11}" value="{{ old('phone') }}" required></label></div>
        <label>Email<input name="email" type="email" autocomplete="email" maxlength="190" placeholder="Không bắt buộc" value="{{ old('email') }}"></label>
        <label>Khóa học {{ $consultation ? '(nếu có)' : '*' }}<select name="course_id" id="enrollment-course" @required(!$consultation)><option value="">{{ $consultation ? 'Tư vấn chung' : 'Chọn khóa học bạn muốn đăng ký' }}</option>@foreach($courses as $course)<option value="{{ $course->id }}" data-basic="{{ $course->title === \App\Support\BasicComputingCourse::TITLE ? '1' : '0' }}" @selected(old('course_id', request('course')) == $course->id)>{{ $course->title }}</option>@endforeach</select></label>
        @unless($consultation)<fieldset class="schedule-options"><legend>Lịch học mong muốn</legend><div class="schedule-grid"><label class="schedule-choice"><input type="radio" name="study_schedule" value="246" @checked(old('study_schedule') === '246')><span><b>Thứ 2 · 4 · 6</b><small>Lớp đầu tuần</small></span></label><label class="schedule-choice"><input type="radio" name="study_schedule" value="357" @checked(old('study_schedule') === '357')><span><b>Thứ 3 · 5 · 7</b><small>Lớp xen kẽ trong tuần</small></span></label></div><small>Áp dụng cho Ứng dụng CNTT cơ bản. Giờ học và ngày khai giảng được trung tâm xác nhận sau.</small></fieldset>@endunless
        <label>{{ $consultation ? 'Nội dung cần tư vấn' : 'Lời nhắn thêm' }}<textarea name="message" maxlength="3000" placeholder="Bạn có thể chia sẻ mục tiêu học tập hoặc câu hỏi tại đây.">{{ old('message') }}</textarea></label>
        <label class="check"><input type="checkbox" name="consent" value="1" required> Tôi đồng ý để trung tâm sử dụng thông tin đã cung cấp để tiếp nhận đăng ký và liên hệ.</label>
        <button type="submit">{{ $consultation ? 'Gửi yêu cầu tư vấn' : 'Gửi đăng ký khóa học' }} <span aria-hidden="true">↗</span></button>
    </form>
    @unless($consultation)<p class="form-footnote">Bạn muốn đăng ký thi? <a href="/nop-ho-so">Nộp hồ sơ dự thi tại đây →</a></p>@endunless
</section>
<script src="{{ asset('documents.js') }}?v={{ filemtime(public_path('documents.js')) }}" defer></script>
