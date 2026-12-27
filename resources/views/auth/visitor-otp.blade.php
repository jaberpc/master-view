<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#eff0ff">
<title>تأیید شماره موبایل | ماستر ویو</title>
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
.lg-card h2{text-align:center;font-size:20px;font-weight:800;margin:0 0 12px;color:#0f1424}
.lg-hint{margin:0 4px 20px;font-size:13px;line-height:1.9;color:#5a6484;text-align:center}
.lg-notice{background:#e9f8ec;color:#0b7a22;border-radius:12px;padding:10px 12px;font-size:13px;margin-bottom:14px;text-align:center}
.lg-error{background:#fff0f1;color:#b42336;border-radius:12px;padding:10px 12px;font-size:13px;margin-bottom:14px}
.lg-field{display:flex;align-items:center;gap:12px;height:64px;margin-bottom:16px;padding:0 16px;border:1.5px solid #d9deef;border-radius:16px;background:#fff;cursor:text}
.lg-field:focus-within{border-color:#8fa6f0;box-shadow:0 0 0 3px rgba(44,79,205,.1)}
.lg-field svg{width:24px;height:24px;flex:none;color:#4b5571}
.lg-field input{flex:1;min-width:0;height:100%;border:0;outline:0;background:transparent;font:inherit;color:#151d38;padding:0}
.lg-field-code input{text-align:center;font-size:22px;font-weight:700;letter-spacing:8px;direction:ltr}
.lg-field-code input::placeholder{font-size:15px;font-weight:400;letter-spacing:0;color:#7a829b;opacity:1}
.lg-submit{width:100%;height:58px;border:0;border-radius:16px;background:linear-gradient(100deg,#2448c8,#1d3cc0);color:#fff;font:inherit;font-size:20px;font-weight:800;cursor:pointer;box-shadow:0 10px 20px rgba(33,72,207,.24)}
.lg-submit:focus-visible,.lg-link:focus-visible{outline:3px solid #8299f1;outline-offset:2px}
.lg-switch{display:flex;align-items:center;justify-content:center;gap:10px;margin-top:22px;font-size:14px;color:#4f5878;font-weight:700}
.lg-switch:before,.lg-switch:after{content:"";flex:1;height:1px;background:#dfe3f0}
.lg-link{border:0;background:transparent;color:#1f45c8;font:inherit;font-weight:800;cursor:pointer;padding:0;text-decoration:none}
.lg-foot{display:flex;align-items:center;justify-content:center;gap:8px;margin-top:auto;padding-top:24px;font-size:14px;color:#4f5878;font-weight:700}
.lg-foot svg{width:22px;height:22px;color:#2448c8}
@media(max-height:760px){.lg{padding-top:24px}.lg-brand{margin-bottom:16px}.lg-logo{width:80px;height:75px}.lg-brand h1{font-size:28px}}
</style>
</head>
<body>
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
        <h2>تأیید شماره موبایل</h2>
        <p class="lg-hint">کد یکبارمصرف به شماره {{ $mobile }} ارسال شد. اعتبار کد ۲ دقیقه است.</p>

        @if(session('status'))<div class="lg-notice" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="lg-error" role="alert">{{ $errors->first() }}</div>@endif

        <form method="post" action="{{ route('visitor.otp.verify') }}">
            @csrf
            <label class="lg-field lg-field-code">
                <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9۰-۹]{6}" placeholder="کد تأیید" aria-label="کد تأیید" required autofocus>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/><path d="M12 14.5v2"/></svg>
            </label>
            <button class="lg-submit" type="submit">تأیید و ادامه</button>
        </form>

        <div class="lg-switch">
            <span>شماره را اشتباه وارد کردهاید؟ <a class="lg-link" href="{{ route('visitor.login') }}">بازگشت به ورود</a></span>
        </div>
    </section>

    <footer class="lg-foot">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.4 7.5 9.5 4.3-1.1 7.5-4.9 7.5-9.5V6L12 3Z"/><path d="m9 12 2 2 4-4"/></svg>
        <span>ورود امن به پنل ویزیتور</span>
    </footer>
</main>
</body>
</html>