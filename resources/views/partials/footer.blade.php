@if(!in_array($page,['admin','manage','login','register']))
<section class="cta-band wrap"><div><div class="eyebrow">BƯỚC TIẾP THEO CỦA BẠN</div><h2>Một khởi đầu nhỏ.<br>Một tương lai rộng mở.</h2><p>Để E-sky giúp bạn tìm chương trình học phù hợp.</p></div><a class="button white" href="/dang-ky">Bắt đầu cùng E-sky <span aria-hidden="true">↗</span></a><span class="cta-decoration" aria-hidden="true">↗</span></section>
@endif
<footer><div class="wrap footer-grid"><div class="footer-about"><a class="brand" href="/">E-sky<span class="brand-dot">.</span></a><p>Học tập hôm nay.<br>Tự tin cho hành trình ngày mai.</p><span class="footer-badge">NGOẠI NGỮ · TIN HỌC · CÔNG NGHỆ</span></div><div><h3>Khám phá</h3><a href="/khoa-hoc">Chương trình đào tạo</a><a href="/lich-thi">Lịch thi & chứng chỉ</a><a href="/tin-tuc">Tin tức & thông báo</a></div><div><h3>Dành cho học viên</h3><a href="/dang-ky">Đăng ký tư vấn</a><a href="/nop-ho-so">Nộp hồ sơ dự thi</a><a href="/tra-cuu-ho-so">Tra cứu hồ sơ</a></div><div><h3>Trung tâm E-sky</h3><p>Trung tâm Ngoại ngữ & Tin học</p><p>Phân hiệu Trường Đại học<br>Bình Dương tại Cà Mau</p><a class="footer-contact" href="/lien-he">Kết nối với chúng tôi ↗</a></div></div><div class="wrap footer-bottom"><span>© {{ date('Y') }} E-sky. Cùng bạn mở rộng tương lai.</span><a href="/login">Quản trị nội bộ ↗</a></div></footer>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
const toggle = document.querySelector('.menu-toggle');
const navigation = document.getElementById('main-nav');
toggle?.addEventListener('click', () => {
    const expanded = toggle.getAttribute('aria-expanded') !== 'true';
    toggle.setAttribute('aria-expanded', String(expanded));
    toggle.setAttribute('aria-label', expanded ? 'Đóng menu' : 'Mở menu');
    navigation.classList.toggle('is-open', expanded);
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && toggle?.getAttribute('aria-expanded') === 'true') {
        toggle.click(); toggle.focus();
    }
});
</script>
