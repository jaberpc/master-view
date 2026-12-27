<!doctype html>
<html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>تنظیمات ورود ویزیتورها</title>
<style>body{font-family:Tahoma,sans-serif;background:#f4f6fa;color:#172033;margin:0;padding:24px}.card{max-width:620px;margin:30px auto;background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:24px}label{display:block;margin:16px 0 7px}input{width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd5e1;border-radius:8px}button{margin-top:18px;padding:11px 20px;border:0;border-radius:8px;background:#1d4ed8;color:#fff}.success{color:#166534}.errors{color:#b42336}.hint{color:#64748b;font-size:12px;line-height:2}</style></head><body>
<main class="card"><h2>تنظیمات ورود ویزیتورها</h2><p class="hint">رمز پیش‌فرض فقط برای ورود اولیه با کد ویزیتور استفاده می‌شود. پس از تأیید پیامک، این مسیر برای حساب تکمیل‌شده بسته خواهد شد. رمز به‌صورت هش ذخیره می‌شود.</p>
@if(session('success'))<p class="success">{{ session('success') }}</p>@endif
@if($errors->any())<div class="errors">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<form method="post" action="{{ route('visitor-auth-settings.update') }}">@csrf @method('put')
<label for="default_password">رمز پیش‌فرض جدید (برای تغییر، مقدار وارد کنید)</label><input id="default_password" name="default_password" type="password" minlength="4" maxlength="100" autocomplete="new-password">
<label><input style="width:auto" type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $settings->is_enabled))> فعال‌سازی ورود اولیه ویزیتورها</label>
<button type="submit">ذخیره تنظیمات</button></form></main></body></html>
