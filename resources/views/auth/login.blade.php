<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#eff0ff">
<title>ورود | ماستر ویو</title>
@vite(['resources/css/app.css'])
<style>
.auth-page{--auth-blue:#2048cf;--auth-ink:#11152b;position:relative;isolation:isolate;display:flex;flex-direction:column;align-items:center;width:100%;max-width:520px;min-height:100svh;margin:0 auto;padding:35px 18px max(76px,env(safe-area-inset-bottom));overflow:hidden;background:linear-gradient(145deg,#f7f7ff 0%,#eeeefe 56%,#e9eaff 100%);font-family:IRANSans,Tahoma,sans-serif;color:var(--auth-ink)}
.auth-page:before{content:"";position:absolute;z-index:-1;left:-18%;right:-18%;top:235px;height:125px;border-radius:50%;background:linear-gradient(160deg,rgba(213,216,255,.5),rgba(255,255,255,.12));transform:rotate(-5deg)}
.auth-waves{position:absolute;z-index:-1;left:0;right:0;bottom:-1px;width:100%;height:145px;pointer-events:none}
.auth-brand{width:100%;display:flex;flex-direction:column;align-items:center;text-align:center;padding:0 0 58px}
.auth-logo{width:150px;height:122px;display:block;overflow:visible}
.auth-brand h1{font-size:35px;line-height:1.35;font-weight:800;letter-spacing:-1.3px;color:#102e9d;margin:0}
.auth-brand p{font-size:17px;font-weight:700;color:#525c7e;margin:7px 0 0}
.auth-card{position:relative;z-index:1;width:100%;max-width:430px;min-height:424px;padding:31px 21px 29px;border:1px solid rgba(255,255,255,.9);border-radius:29px;background:rgba(255,255,255,.79);box-shadow:0 10px 26px rgba(49,56,126,.10);backdrop-filter:blur(8px)}
.auth-card h2{text-align:center;font-size:20px;font-weight:800;margin:0 0 28px;color:#101321}
.auth-error{padding:10px 12px;margin:-12px 0 14px;border-radius:12px;background:#fff0f1;color:#b42336;font-size:12px}
.auth-field{height:53px;display:flex;align-items:center;gap:10px;margin:0 0 16px;padding:0 13px;border:2px solid #e3e3ed;border-radius:15px;background:rgba(255,255,255,.46);box-shadow:inset 0 1px 2px rgba(24,35,78,.025)}
.auth-field:focus-within{border-color:#aab8f0;box-shadow:0 0 0 3px rgba(44,79,205,.08)}
.auth-field input{width:100%;min-width:0;height:100%;padding:0;border:0;outline:0;background:transparent;color:#202746;font:inherit;font-size:15px;text-align:right}
.auth-field input::placeholder{color:#626b88;opacity:1}
.auth-field-icon{width:25px;height:25px;flex:none;color:#414b6a}
.auth-toggle{width:29px;height:34px;display:grid;place-items:center;flex:none;border:0;padding:0;background:transparent;color:#414b6a;cursor:pointer}
.auth-remember{display:flex;align-items:center;gap:10px;margin:19px 2px 25px;font-size:15px;font-weight:600;color:#171a2a;cursor:pointer}
.auth-remember input{appearance:none;width:22px;height:22px;flex:none;margin:0;border:2px solid #252b3e;border-radius:5px;background:transparent;display:grid;place-items:center}
.auth-remember input:checked{background:#2148cf;border-color:#2148cf}
.auth-remember input:checked:after{content:"";width:10px;height:6px;border:2px solid white;border-top:0;border-right:0;transform:rotate(-45deg) translate(1px,-1px)}
.auth-submit{width:100%;height:55px;display:flex;align-items:center;justify-content:center;gap:13px;border:0;border-radius:15px;background:linear-gradient(105deg,#285fe8 0%,#2038b7 100%);box-shadow:0 9px 18px rgba(35,67,191,.2);color:white;font:inherit;font-size:21px;font-weight:800;cursor:pointer}
.auth-submit:focus-visible,.auth-toggle:focus-visible{outline:3px solid #8299f1;outline-offset:3px}
.auth-submit svg{width:26px;height:26px}
@media(min-width:700px){.auth-page{justify-content:center;padding-top:34px}.auth-brand{padding-bottom:42px}.auth-card{min-height:0;padding:31px 25px 34px}}
@media(max-height:740px) and (max-width:600px){.auth-page{padding-top:18px}.auth-brand{padding-bottom:25px}.auth-logo{width:115px;height:92px}.auth-brand h1{font-size:29px}.auth-brand p{font-size:14px}.auth-card{min-height:0;padding-top:23px}.auth-card h2{margin-bottom:20px}}
</style>
</head>
<body>
<main class="auth-page">
  <section class="auth-brand" aria-label="ماستر ویو">
    <svg class="auth-logo" viewBox="0 0 180 145" role="img" aria-label="نشان ماستر ویو">
      <defs><linearGradient id="mvLogoBlue" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#35a8f4"/><stop offset="1" stop-color="#1235b5"/></linearGradient></defs>
      <path d="M22 94C17 58 43 26 78 19c23-5 44 2 59 16" fill="none" stroke="url(#mvLogoBlue)" stroke-width="7" stroke-linecap="round"/>
      <path d="M128 19l17 1-8 15" fill="none" stroke="#2478df" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>
      <path d="M38 94c0-5 3-9 8-11l14-6v37c0 5-4 8-9 6l-7-3c-4-2-6-5-6-10V94Z" fill="#173cb8"/>
      <rect x="68" y="58" width="19" height="62" rx="4" fill="#1745c5"/>
      <rect x="94" y="39" width="19" height="81" rx="4" fill="#1745c5"/>
      <path d="M120 15c0-4 3-7 7-7h14c4 0 7 3 7 7v77c0 15-8 28-21 35l-7 4V15Z" fill="#163db8"/>
      <path d="M22 94C17 58 43 26 78 19c23-5 44 2 59 16" fill="none" stroke="url(#mvLogoBlue)" stroke-width="6" stroke-linecap="round"/>
    </svg>
    <h1>ماستر ویو</h1>
    <p>سامانه مدیریت فروش و تارگت</p>
  </section>

  <section class="auth-card">
    <h2>ورود به حساب کاربری</h2>
    @if($errors->any())<div class="auth-error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('login.store') }}">
      @csrf
      <div class="auth-field">
        <input id="identifier" type="text" name="identifier" value="{{ old('identifier') }}" required maxlength="100" autocomplete="username" placeholder="شماره موبایل" aria-label="شماره موبایل">
        <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg>
      </div>
      <div class="auth-field">
        <button class="auth-toggle" type="button" id="authPasswordToggle" aria-label="نمایش رمز عبور" aria-pressed="false">
          <svg id="authEyeIcon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
        <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="کد ملی" aria-label="کد ملی">
        <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14v3"/></svg>
      </div>
      <label class="auth-remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))><span>مرا به خاطر بسپار</span></label>
      <button class="auth-submit" type="submit"><span>ورود</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg></button>
    </form>
  </section>
  <svg class="auth-waves" viewBox="0 0 396 145" preserveAspectRatio="none" aria-hidden="true">
    <path d="M0 55C45 70 70 105 112 99c43-6 69-49 112-43 38 5 58 45 93 43 34-2 53-32 79-37v83H0Z" fill="#d4d7ff" opacity=".8"/>
    <path d="M0 91c48 12 76-31 117-18 37 12 49 51 89 47 39-4 57-51 96-49 38 2 54 34 94 27v47H0Z" fill="#aeb6f5" opacity=".75"/>
    <path d="M0 118c46-9 71-29 108-21 42 9 58 39 96 35 41-4 62-44 103-40 37 4 53 24 89 18v35H0Z" fill="#8f9cf0" opacity=".62"/>
  </svg>
</main>
<script>
(function(){
  const toggle=document.getElementById('authPasswordToggle');
  const password=document.getElementById('password');
  const icon=document.getElementById('authEyeIcon');
  if(!toggle||!password||!icon)return;
  toggle.addEventListener('click',function(){
    const visible=password.type==='password';
    password.type=visible?'text':'password';
    toggle.setAttribute('aria-pressed',String(visible));
    toggle.setAttribute('aria-label',visible?'مخفی کردن رمز عبور':'نمایش رمز عبور');
    icon.innerHTML=visible
      ? '<path d="M3 3l18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.8"/><path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1 0 2-.2 2.9-.5"/>'
      : '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>';
  });
})();
</script>
</body>
</html>