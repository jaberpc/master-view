<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>تنظیمات سامانه پیامک</title>
<style>
@font-face{font-family:IRANSans;src:url('/fonts/IRANSans-web.woff') format('woff');font-weight:400;font-display:swap}
@font-face{font-family:IRANSans;src:url('/fonts/IranianSansBold.ttf') format('truetype');font-weight:700;font-display:swap}
*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#172033;font-family:IRANSans,Tahoma,sans-serif;font-size:14px}
.top{background:#15243b;color:white;padding:18px 4%;display:flex;justify-content:space-between;align-items:center}.layout{display:flex;min-height:calc(100vh - 60px)}
.sidebar{position:sticky;top:0;align-self:flex-start;width:252px;flex:0 0 252px;height:calc(100vh - 60px);overflow-y:auto;background:#fff;border-left:1px solid #e2e8f0;padding:20px 14px}
.sidebar .brand{font-weight:700;padding:8px 12px 20px}.nav a,.nav .disabled{display:flex;align-items:center;gap:6px;padding:11px 12px;margin:3px 0;border-radius:8px;text-decoration:none}.nav a{color:#334155}.nav a:hover,.nav a.active{background:#eaf0ff;color:#1d4ed8}.nav-label{display:block;font-size:11px;color:#94a3b8;margin:18px 12px 7px;font-weight:700}.main{flex:1;min-width:0}.wrap{max-width:1000px;margin:28px auto;padding:0 20px}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:22px;margin-bottom:18px}.fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
label{display:block;font-size:12px;color:#475569;margin-bottom:7px}input{width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:11px;background:white;font:inherit}button,.btn{border:0;border-radius:8px;padding:11px 18px;background:#1d4ed8;color:white;font:inherit;cursor:pointer}
.muted,.help{color:#64748b;font-size:12px}.help{margin-top:6px;line-height:1.9}.success,.errors{padding:12px;border-radius:9px;margin-bottom:16px}.success{background:#ecfdf5;color:#166534;border:1px solid #bbf7d0}.errors{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.full{grid-column:1/-1}.toggle{display:flex;align-items:center;gap:10px}.toggle input{width:18px;height:18px}
.status{display:inline-block;padding:5px 10px;border-radius:20px;background:#f1f5f9;color:#475569;font-size:11px}
@media(max-width:850px){.layout{display:block}.sidebar{position:relative;width:100%;height:auto;max-height:42vh;overflow-y:auto;flex:auto;border-left:0;border-bottom:1px solid #e2e8f0}.fields{grid-template-columns:1fr}}
</style>
@include('partials.admin-shell-styles')
</head><body>
@include('partials.top-header')
<div class="layout"><aside class="sidebar"><div class="brand">مدیریت سامانه</div><nav class="nav">@include('partials.sidebar-links', ['active' => 'sms-settings'])</nav></aside>
<div class="main"><main class="wrap">
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:20px;flex-wrap:wrap">
<div><h1 style="font-size:23px;margin:0 0 6px">تنظیمات سامانه پیامک</h1><div class="muted">اتصال پنل ملی پیامک و مدیریت الگوی ارسال</div></div>
<span class="status">{{ $settings->is_enabled ? 'فعال' : 'غیرفعال' }}</span>
</div>
@if(session('success'))<div class="success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="errors">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<section class="card">
<h2 style="font-size:16px;margin:0 0 8px">اطلاعات اتصال ملی پیامک</h2>
<p class="muted" style="line-height:2;margin:0 0 20px">کلید API به‌صورت رمزنگاری‌شده در پایگاه داده ذخیره می‌شود. برای حفظ کلید فعلی، فیلد آن را خالی بگذارید.</p>
<form method="post" action="{{ route('sms-settings.update') }}">@csrf @method('put')
<div class="fields">
<div><label for="username">نام کاربری وب‌سرویس</label><input id="username" name="username" value="{{ old('username', $settings->username) }}" maxlength="150" required dir="ltr" autocomplete="off"></div>
<div><label for="api_key">کلید API</label><input id="api_key" name="api_key" type="password" value="" maxlength="500" dir="ltr" autocomplete="new-password" placeholder="{{ $hasApiKey ? 'کلید ذخیره شده است؛ برای جایگزینی وارد کنید' : 'کلید API ملی پیامک' }}"><div class="help">{{ $hasApiKey ? 'کلید API ثبت شده است و برای امنیت نمایش داده نمی‌شود.' : 'هنوز کلید API ثبت نشده است.' }}</div></div>
<div><label for="pattern_code">کد الگوی پیامک (Pattern ID)</label><input id="pattern_code" name="pattern_code" value="{{ old('pattern_code', $settings->pattern_code) }}" maxlength="100" required dir="ltr" autocomplete="off"></div>
<div><label for="welcome_sender_number">شماره فرستنده پیامک اطلاع‌رسانی</label><input id="welcome_sender_number" name="welcome_sender_number" value="{{ old('welcome_sender_number', $settings->welcome_sender_number ?: '2143995000') }}" maxlength="30" dir="ltr" required><div class="help">شماره باید در حساب ملی پیامک مجاز و فعال باشد.</div></div>
<div class="full"><label for="welcome_message_template">متن پیامک پس از فعال‌سازی</label><textarea id="welcome_message_template" name="welcome_message_template" rows="4" maxlength="1000" required style="width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:11px;font:inherit">{{ old('welcome_message_template', str_replace('کد ویزیتور:', 'کد پرسنلی ویزیتور:', $settings->welcome_message_template ?: 'حساب ماستر ویو فعال شد. کد پرسنلی ویزیتور: {visitor_code} | موبایل ورود: {mobile}')) }}</textarea><div class="help">متغیرهای مجاز: <bdi dir="ltr">{visitor_code}</bdi>، <bdi dir="ltr">{mobile}</bdi> و <bdi dir="ltr">{national_id}</bdi>. به‌دلیل حساسیت کد ملی، در متن پیش‌فرض درج نشده است.</div></div>
<div class="full"><div class="help">الگوی پیامک تأیید باید دقیقاً یک متغیر با شناسه <bdi dir="ltr">{0}</bdi> داشته باشد. هنگام ارسال OTP، کد یک‌بارمصرف به‌عنوان پارامتر اول الگو در این جایگاه قرار می‌گیرد؛ پارامتر اضافی ارسال نمی‌شود.</div></div>
<div class="full">
<label class="toggle"><input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $settings->is_enabled))> فعال‌سازی ارسال پیامک از طریق سامانه</label>
<div class="help">فعال‌سازی فقط پس از تکمیل اطلاعات اتصال امکان‌پذیر است. ذخیره این تنظیمات به‌تنهایی هیچ پیامکی ارسال نمی‌کند.</div>
</div>
<div class="full"><button type="submit">ذخیره تنظیمات</button></div>
</div></form>
</section>
<section class="card"><h2 style="font-size:16px;margin:0 0 8px">تست اتصال و ارسال آزمایشی</h2>
<p class="muted" style="line-height:2;margin:0 0 14px">با اجرای تست، یک پیامک واقعی با کد آزمایشی 123456 از طریق الگوی ثبت‌شده ارسال می‌شود و ممکن است هزینه داشته باشد.</p>
@if(session('sms_test_success'))<div class="success">{{ session('sms_test_success') }}</div>@endif
@if(session('sms_test_error'))<div class="errors">{{ session('sms_test_error') }}</div>@endif
<form method="post" action="{{ route('sms-settings.test') }}">
@csrf
<div style="max-width:480px;margin-bottom:14px">
<label for="test_mobile">شماره موبایل مقصد</label>
<input id="test_mobile" name="mobile" value="{{ old('mobile') }}" inputmode="numeric" dir="ltr" placeholder="09123456789" maxlength="11" required>
</div>
<button type="submit" onclick="return confirm('یک پیامک واقعی و احتمالاً هزینه‌دار ارسال شود؟')">ارسال پیامک آزمایشی</button>
</form>
</section>

<section class="card"><h2 style="font-size:16px;margin:0 0 8px">تست خط پیامک اطلاع‌رسانی</h2>
<p class="muted" style="line-height:2;margin:0 0 14px">این تست، پیامک نمونه فعال‌سازی را از شماره فرستنده {{ $settings->welcome_sender_number ?: 'تنظیم‌نشده' }} ارسال می‌کند؛ با تست OTP متفاوت است و ممکن است هزینه داشته باشد.</p>
@if(session('welcome_sms_test_success'))<div class="success">{{ session('welcome_sms_test_success') }}</div>@endif
@if(session('welcome_sms_test_error'))<div class="errors">{{ session('welcome_sms_test_error') }}</div>@endif
<form method="post" action="{{ route('sms-settings.test-welcome') }}">
@csrf
<div style="max-width:480px;margin-bottom:14px">
<label for="welcome_test_mobile">شماره موبایل مقصد</label>
<input id="welcome_test_mobile" name="mobile" value="{{ old('mobile') }}" inputmode="numeric" dir="ltr" placeholder="09123456789" maxlength="11" required>
</div>
<button type="submit" onclick="return confirm('یک پیامک واقعی از خط اطلاع‌رسانی ارسال شود؟ ممکن است هزینه داشته باشد.')">تست ارسال پیامک اطلاع‌رسانی</button>
</form>
</section>
</main></div></div></body></html>
