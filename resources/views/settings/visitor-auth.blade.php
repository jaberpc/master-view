<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>تنظیمات ورود ویزیتورها</title>
@include('partials.admin-shell-styles')
<style>
.settings-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:22px;max-width:760px}
.settings-card label{display:block;font-size:13px;margin:18px 0 7px;color:#334155}
.settings-card input[type=password]{width:100%;max-width:420px;padding:11px;border:1px solid #cbd5e1;border-radius:8px;font:inherit}
.settings-card button{border:0;border-radius:8px;padding:10px 18px;background:#1d4ed8;color:#fff;font:inherit;cursor:pointer;margin-top:18px}
.settings-hint{font-size:12px;line-height:2;color:#64748b}
.settings-success{background:#ecfdf5;color:#166534;padding:12px;border-radius:9px;margin:12px 0}
.settings-errors{background:#fef2f2;color:#991b1b;padding:12px;border-radius:9px;margin:12px 0}
</style>
</head>
<body>
@include('partials.top-header')
<div class="layout">
<aside class="sidebar"><div class="brand">مدیریت سامانه</div><nav class="nav">@include('partials.sidebar-links', ['active' => 'visitor-auth-settings'])</nav></aside>
<div class="main"><main class="wrap">
<h1 style="font-size:23px;margin-bottom:6px">تنظیمات ورود ویزیتورها</h1>
<p class="muted">مدیریت رمز پیش‌فرض و فعال‌سازی ورود اولیه ویزیتورها</p>
<section class="settings-card">
<p class="settings-hint">رمز پیش‌فرض فقط برای ورود اولیه با کد پرسنلی ویزیتور استفاده می‌شود. پس از تأیید پیامک، این مسیر برای حساب تکمیل‌شده بسته خواهد شد. رمز به‌صورت هش ذخیره می‌شود.</p>
@if(session('success'))<div class="settings-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="settings-errors">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<form method="post" action="{{ route('visitor-auth-settings.update') }}">
@csrf @method('put')
<label for="default_password">رمز پیش‌فرض جدید (برای تغییر، مقدار وارد کنید)</label>
<input id="default_password" name="default_password" type="password" minlength="4" maxlength="100" autocomplete="new-password">
<label style="display:flex;align-items:center;gap:9px"><input style="width:auto" type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $settings->is_enabled))> فعال‌سازی ورود اولیه ویزیتورها</label>
<button class="btn btn-primary" type="submit">ذخیره تنظیمات</button>
</form>
</section>
</main></div></div>
@include('partials.jalali-date-picker')
</body></html>