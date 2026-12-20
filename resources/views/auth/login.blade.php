<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>ورود | رصد فروش تارگت</title>
<style>
@font-face{font-family:'IranSans';src:url('/fonts/IRANSans-web.woff') format('woff');font-style:normal;font-weight:400;font-display:swap}
@font-face{font-family:'IranSans';src:url('/fonts/IranianSansBold.ttf') format('truetype');font-style:normal;font-weight:700;font-display:swap}
*{box-sizing:border-box}body{margin:0;background:#f3f6fb;color:#172033;font-family:'IranSans',Tahoma,Arial,sans-serif;display:grid;place-items:center;min-height:100vh}.panel{width:min(420px,92vw);background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:32px;box-shadow:0 12px 40px #17203312}h1{font-size:22px;margin:0 0 8px}p{color:#64748b;font-size:13px;margin:0 0 24px}label{display:block;font-size:13px;margin:14px 0 7px}input{width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:9px;font:inherit}button{width:100%;margin-top:22px;background:#1d4ed8;color:#fff;border:0;border-radius:9px;padding:13px;font:inherit;cursor:pointer}.error{color:#b91c1c;font-size:12px;margin-top:8px}
</style></head>
<body><main class="panel"><h1>سامانه رصد فروش تارگت</h1><p>برای ورود، اطلاعات حساب کاربری خود را وارد کنید.</p>
@if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('login.store') }}">@csrf
<label>ایمیل</label><input type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
<label>رمز عبور</label><input type="password" name="password" required autocomplete="current-password">
<label><input style="width:auto" type="checkbox" name="remember" value="1"> مرا به خاطر بسپار</label>
<button type="submit">ورود به سامانه</button></form></main></body></html>
