<a class="skip-link" href="#main-content">Đến nội dung chính</a>
<div class="topbar"><div class="wrap"><span>Đồng hành cùng bạn trên hành trình phát triển</span><a href="/tra-cuu-ho-so">Tra cứu hồ sơ <span aria-hidden="true">↗</span></a></div></div>
<header class="site-header"><div class="wrap nav">
    <a class="brand" href="/" aria-label="E-sky — Trang chủ"><span class="brand-symbol" aria-hidden="true">e<span>↗</span></span><span>E-sky<span class="brand-dot">.</span><small>NGOẠI NGỮ & TIN HỌC</small></span></a>
    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav" aria-label="Mở menu">☰</button>
    <nav id="main-nav" aria-label="Điều hướng chính">
        @foreach(['/' =>'Trang chủ','/khoa-hoc'=>'Khóa học','/lich-thi'=>'Lịch thi','/nop-ho-so'=>'Hồ sơ dự thi','/tin-tuc'=>'Tin tức','/lien-he'=>'Liên hệ'] as $url=>$label)
        <a href="{{ $url }}" @class(['nav-link','active'=> $url==='/' ? request()->is('/') : request()->is(ltrim($url,'/').'*')]) @if($url==='/' ? request()->is('/') : request()->is(ltrim($url,'/').'*')) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
        <a class="button nav-cta" href="/dang-ky">Đăng ký tư vấn <span aria-hidden="true">↗</span></a>
    </nav>
</div></header>
