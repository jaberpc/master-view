<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#eff0ff">
<title>ورود ویزیتور | ماستر ویو</title>
@vite(['resources/css/app.css'])
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;font-family:IRANSans,Tahoma,sans-serif;color:#10172f;background:radial-gradient(ellipse at 12% 8%,#fff 0,#f2f2ff 42%,#e9ecff 100%)}
.lg{max-width:520px;min-height:100svh;margin:0 auto;padding:44px 18px 28px;display:flex;flex-direction:column;align-items:stretch}
.lg-brand{text-align:center;margin-bottom:26px}
.lg-logo{width:104px;height:97px;display:block;margin:0 auto}
.lg-brand h1{font-size:34px;font-weight:800;color:#1024a8;margin:8px 0 4px;letter-spacing:-.5px}
.lg-brand p{margin:0;font-size:15px;font-weight:700;color:#4f5878}
.lg-card{background:rgba(255,255,255,.94);border:1px solid #fff;border-radius:28px;padding:26px 20px 24px;box-shadow:0 12px 30px rgba(49,56,126,.11)}
.lg-card h2{text-align:center;font-size:20px;font-weight:800;margin:0 0 20px;color:#0f1424}
.lg-error{background:#fff0f1;color:#b42336;border-radius:12px;padding:10px 12px;font-size:13px;margin-bottom:14px}
.lg-tabs{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px;padding:5px;background:#eef0f8;border:1px solid #e0e4f2;border-radius:999px;margin-bottom:22px}
.lg-tab{display:flex;align-items:center;justify-content:center;gap:6px;min-width:0;white-space:nowrap;border:0;background:transparent;border-radius:999px;padding:12px 4px;font:inherit;font-size:clamp(12.5px,3.7vw,15px);font-weight:700;line-height:1.4;color:#3d4766;cursor:pointer}
.lg-tab svg{width:clamp(16px,4.6vw,20px);height:clamp(16px,4.6vw,20px);flex:none}
.lg-tab[aria-selected="true"]{background:linear-gradient(100deg,#2a5fe6,#1d3cc0);color:#fff;box-shadow:0 6px 14px rgba(33,72,207,.25)}
.lg-tab:focus-visible,.lg-submit:focus-visible,.lg-link:focus-visible{outline:3px solid #8299f1;outline-offset:2px}
.lg-form[hidden]{display:none}
.lg-field{display:flex;align-items:center;gap:12px;height:58px;margin-bottom:14px;padding:0 16px;border:1.5px solid #d9deef;border-radius:16px;background:#fff;cursor:text}
.lg-field:focus-within{border-color:#8fa6f0;box-shadow:0 0 0 3px rgba(44,79,205,.1)}
.lg-field svg{width:24px;height:24px;flex:none;color:#4b5571}
.lg-field input{flex:1;min-width:0;height:100%;border:0;outline:0;background:transparent;font:inherit;font-size:16px;color:#151d38;text-align:right;padding:0}
.lg-field input::placeholder{color:#7a829b;opacity:1}
.lg-remember{display:flex;align-items:center;justify-content:flex-start;gap:10px;margin:8px 2px 22px;font-size:15px;font-weight:700;color:#1a1f33;cursor:pointer}
.lg-remember input{appearance:none;width:24px;height:24px;margin:0;border:2px solid #3a4159;border-radius:6px;background:#fff;display:grid;place-items:center;cursor:pointer}
.lg-remember input:checked{background:#2148cf;border-color:#2148cf}
.lg-remember input:checked:after{content:"";width:6px;height:11px;border:solid #fff;border-width:0 2.5px 2.5px 0;transform:rotate(45deg) translate(-1px,-1px)}
.lg-submit{width:100%;height:58px;border:0;border-radius:16px;background:linear-gradient(100deg,#2448c8,#1d3cc0);color:#fff;font:inherit;font-size:20px;font-weight:800;cursor:pointer;box-shadow:0 10px 20px rgba(33,72,207,.24)}
.lg-switch{display:flex;align-items:center;justify-content:center;gap:10px;margin-top:22px;font-size:14px;color:#4f5878;font-weight:700}
.lg-switch:before,.lg-switch:after{content:"";flex:1;height:1px;background:#dfe3f0}
.lg-link{border:0;background:transparent;color:#1f45c8;font:inherit;font-weight:800;cursor:pointer;padding:0}
.lg-hint{margin:0 4px 14px;font-size:13px;line-height:1.9;color:#5a6484;text-align:center}
@media(max-height:760px){.lg{padding-top:24px}.lg-brand{margin-bottom:16px}.lg-logo{width:80px;height:75px}.lg-brand h1{font-size:28px}}
</style>
</head>
<body>
@php($mode = old('mode', 'returning'))
<main class="lg">
    <header class="lg-brand">
        <svg class="lg-logo" viewBox="0 0 150 140" role="img" aria-label="نشان ماستر ویو">
            <defs><linearGradient id="lgBars" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#3a7bff"/><stop offset="1" stop-color="#1a3fd0"/></linearGradient></defs>
            <rect x="6" y="72" width="26" height="68" rx="13" fill="url(#lgBars)"/>
            <rect x="62" y="36" width="26" height="104" rx="13" fill="url(#lgBars)"/>
            <rect x="118" y="0" width="26" height="140" rx="13" fill="url(#lgBars)"/>
        </svg>
        <h1>ماستر ویو</h1>
        <p>سامانه مدیریت فروش و تارگت</p>
    </header>

    <section class="lg-card">
        <h2>ورود به حساب کاربری</h2>

        @if($errors->any())<div class="lg-error" role="alert">{{ $errors->first() }}</div>@endif

        <div class="lg-tabs" role="tablist" aria-label="نوع ورود">
            <button type="button" role="tab" id="tab-returning" class="lg-tab" data-tab="returning" aria-controls="panel-returning" aria-selected="{{ $mode === 'first' ? 'false' : 'true' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4.5"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>
                <span>ورود کاربران</span>
            </button>
            <button type="button" role="tab" id="tab-first" class="lg-tab" data-tab="first" aria-controls="panel-first" aria-selected="{{ $mode === 'first' ? 'true' : 'false' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 9.5 12 12l-3 3-2 1 1-2 3-3 2.5-2.5"/><path d="M15 4c2.5 1 4.5 3.5 5 6.5L17 14l-4-4 2-6Z"/><path d="M6 14c-1.5 1-2 3.5-2 6 2.5 0 5-.5 6-2"/></svg>
                <span>فعال‌سازی اولیه</span>
            </button>
        </div>

        {{-- ورود کاربران فعال‌شده --}}
        <form id="panel-returning" class="lg-form" role="tabpanel" aria-labelledby="tab-returning" method="post" action="{{ route('login.store') }}" @if($mode === 'first') hidden @endif>
            @csrf
            <input type="hidden" name="mode" value="returning">
            <label class="lg-field">
                <input id="mobile" name="mobile" inputmode="tel" autocomplete="tel" placeholder="شماره موبایل" aria-label="شماره موبایل" value="{{ $mode === 'first' ? '' : old('mobile') }}" maxlength="30" required>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M11 18.5h2"/></svg>
            </label>
            <label class="lg-field">
                <input id="national_id" name="national_id" inputmode="numeric" autocomplete="off" placeholder="کد ملی" aria-label="کد ملی" maxlength="10" required>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><circle cx="9" cy="11" r="2.2"/><path d="M5.8 16c.6-1.6 1.8-2.4 3.2-2.4s2.6.8 3.2 2.4M14.5 10h4M14.5 13.5h3"/></svg>
            </label>
            <label class="lg-remember">
                <input type="checkbox" name="remember" value="1">
                <span>مرا به خاطر بسپار</span>
            </label>
            <button class="lg-submit" type="submit">ورود</button>
            <div class="lg-switch">
                <span>اولین ورود؟ <button type="button" class="lg-link" data-tab="first">فعال‌سازی حساب</button></span>
            </div>
        </form>

        {{-- فعال‌سازی اولیه ویزیتور --}}
        <form id="panel-first" class="lg-form" role="tabpanel" aria-labelledby="tab-first" method="post" action="{{ route('login.store') }}" @if($mode !== 'first') hidden @endif>
            @csrf
            <input type="hidden" name="mode" value="first">
            <label class="lg-field">
                <input id="visitor_code" name="visitor_code" value="{{ $mode === 'first' ? old('visitor_code') : '' }}" autocomplete="username" placeholder="کد پرسنلی ویزیتور" aria-label="کد پرسنلی ویزیتور" required>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M4 12h10M4 17h7"/></svg>
            </label>
            <label class="lg-field">
                <input id="first_password" type="password" name="password" autocomplete="current-password" placeholder="رمز پیش‌فرض سامانه" aria-label="رمز پیش‌فرض سامانه" required>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/></svg>
            </label>
            <p class="lg-hint">این روش فقط برای اولین ورود است. پس از تأیید پیامک، ورود با موبایل و کد ملی انجام می‌شود.</p>
            <button class="lg-submit" type="submit">ارسال کد تأیید</button>
            <div class="lg-switch">
                <span>قبلاً فعال‌سازی کرده‌اید؟ <button type="button" class="lg-link" data-tab="returning">ورود کاربران</button></span>
            </div>
        </form>

    </section>
</main>
<script>
(function(){
    const tabs=document.querySelectorAll('[role="tab"]');
    const panels={returning:document.getElementById('panel-returning'),first:document.getElementById('panel-first')};
    function show(name){
        tabs.forEach(t=>t.setAttribute('aria-selected',String(t.dataset.tab===name)));
        Object.keys(panels).forEach(k=>{panels[k].hidden=(k!==name);});
    }
    document.querySelectorAll('[data-tab]').forEach(el=>el.addEventListener('click',()=>show(el.dataset.tab)));
})();
</script>
</body>
</html>
