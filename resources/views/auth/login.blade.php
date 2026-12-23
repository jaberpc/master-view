<!doctype html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#eef0ff"><title>ورود ویزیتور | ماستر ویو</title>@vite(['resources/css/app.css'])</head>
<body><main class="mv-shell mv-login-page">
  <section class="mv-brand">
    <div class="mv-logo" aria-hidden="true">▥</div>
    <h1>ماستر ویو</h1>
    <p>سامانه مدیریت فروش و تارگت</p>
  </section>
  <section class="mv-card mv-login-card">
    <h2>ورود به حساب کاربری</h2>
    @if($errors->any())<div class="mv-error">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('login.store') }}">@csrf
      <div class="mv-field"><label for="identifier">شماره موبایل</label><div class="mv-input-wrap"><span aria-hidden="true">♙</span><input id="identifier" type="tel" name="identifier" value="{{ old('identifier') }}" required maxlength="20" inputmode="tel" autocomplete="username" placeholder="نام کاربری"></div></div>
      <div class="mv-field"><label for="password">کد ملی</label><div class="mv-input-wrap"><span aria-hidden="true">♙</span><input id="password" type="password" name="password" required inputmode="numeric" autocomplete="current-password" placeholder="رمز عبور"></div></div>
      <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:#252d48;margin:18px 2px"><input type="checkbox" name="remember" value="1" style="width:19px;height:19px;accent-color:#244bd4"> مرا به خاطر بسپار</label>
      <button class="mv-primary" type="submit">ورود　←</button>
    </form>
    <a class="mv-link" href="{{ route('admin.login') }}">ورود مدیران سامانه</a>
  </section>
</main></body></html>