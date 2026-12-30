<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>کاربران و دسترسی‌ها</title>
<style>
@font-face{font-family:'IranSans';src:url('/fonts/IRANSans-web.woff') format('woff');font-weight:400;font-display:swap}
@font-face{font-family:'IranSans';src:url('/fonts/IranianSansBold.ttf') format('truetype');font-weight:700;font-display:swap}
*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#172033;font-family:'IranSans',Tahoma,Arial,sans-serif;font-size:14px}.layout{display:flex;min-height:calc(100vh - 60px)}.sidebar{position:sticky;top:0;align-self:flex-start;height:calc(100vh - 60px);overflow-y:auto;flex:0 0 252px;width:252px;background:#fff;border-left:1px solid #e2e8f0;padding:20px 14px}.brand{font-weight:bold;font-size:15px;padding:8px 12px 20px}.nav-label{font-size:11px;color:#94a3b8;margin:18px 12px 7px;font-weight:bold}.nav a{display:flex;padding:11px 12px;margin:3px 0;border-radius:8px;color:#334155;text-decoration:none}.nav a:hover,.nav a.active{background:#eaf0ff;color:#1d4ed8}.main{flex:1;min-width:0}.wrap{max-width:1180px;margin:28px auto;padding:0 18px}.head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:20px}.muted,.small{color:#64748b;font-size:12px}.card{background:white;border:1px solid #e2e8f0;border-radius:14px;padding:20px;margin-bottom:18px}.card h2{font-size:16px;margin:0 0 16px}.fields{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}label{display:block;font-size:12px;color:#475569;margin-bottom:6px}input,select{width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:10px;background:white;font:inherit}.success{background:#ecfdf5;color:#166534;border:1px solid #bbf7d0;padding:12px;border-radius:9px;margin-bottom:16px}.errors{background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:12px;border-radius:9px;margin-bottom:16px}.tablewrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:850px}th,td{text-align:right;border-bottom:1px solid #e5eaf1;padding:12px 9px;vertical-align:middle}th{font-size:12px;color:#64748b;background:#f8fafc}.pill{border-radius:20px;padding:4px 9px;background:#ecfdf5;color:#166534;font-size:11px}.off{background:#f1f5f9;color:#475569}.edit{min-width:220px}.edit input,.edit select{margin-bottom:6px;padding:7px;font-size:12px}.inline{display:inline}.system{background:#eff6ff;color:#1d4ed8}.btn{display:inline-block;border:0;border-radius:8px;padding:9px 13px;font:inherit;text-decoration:none;cursor:pointer}.btn-primary{background:#1d4ed8;color:#fff}.btn-secondary{background:#e2e8f0;color:#334155}.btn-danger{background:#fee2e2;color:#991b1b}.note{line-height:2;color:#475569;font-size:12px}@media(max-width:950px){.fields{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:800px){.layout{display:block}.sidebar{position:relative;width:100%;height:auto;max-height:42vh;overflow-y:auto;flex:auto;border-left:0;border-bottom:1px solid #e2e8f0}.head{align-items:flex-start;flex-direction:column}}@media(max-width:560px){.fields{grid-template-columns:1fr}}
</style>
@include('partials.admin-shell-styles')</head>
<body>
@include('partials.top-header')
<div class="layout">
<aside class="sidebar"><div class="brand">مدیریت سامانه</div><nav class="nav">@include('partials.sidebar-links', ['active' => 'user-access'])</nav></aside>
<div class="main"><main class="wrap">
<div class="head"><div><h1 style="font-size:23px;margin:0 0 6px">کاربران و دسترسی‌ها</h1><div class="muted">ایجاد حساب کارشناس سایت و تعیین شرکت‌های پخش مجاز</div></div><a class="btn btn-secondary" href="{{ route('admin.dashboard') }}">بازگشت به داشبورد</a></div>
@if(session('success'))<div class="success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="errors">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<section class="card"><h2>ایجاد کارشناس سایت</h2>
@if($companies->isEmpty())<p class="muted">برای ایجاد کارشناس، ابتدا یک شرکت پخش فعال ثبت کنید.</p>@else
<form method="post" action="{{ route('user-access.store') }}">@csrf
<div class="fields">
<div><label>نام نمایشی</label><input name="name" value="{{ old('name') }}" maxlength="255" required></div>
<div><label>ایمیل ورود</label><input type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="off" required></div>
<div><label>رمز عبور اولیه (حداقل ۱۲ نویسه)</label><input type="password" name="password" minlength="12" autocomplete="new-password" required></div>
<div><label>شرکت‌های پخش مجاز (برای انتخاب چند مورد، Ctrl یا انتخاب چندگانه موبایل)</label><select name="distribution_company_ids[]" multiple size="4" required>@foreach($companies as $company)<option value="{{ $company->id }}" @selected(collect(old('distribution_company_ids', []))->contains($company->id))>{{ $company->name }}</option>@endforeach</select></div>
<div><button class="btn btn-primary" type="submit">ایجاد حساب کارشناس</button></div>
</div></form>@endif
<p class="note">حساب جدید فقط نقش «کارشناس سایت» می‌گیرد و به یک یا چند شرکت پخش متصل می‌شود. رمز عبور را از طریق کانال امن در اختیار کارشناس قرار دهید.</p>
</section>
<section class="card"><h2>فهرست کاربران مدیریتی</h2>
@if($users->isEmpty())<p class="muted">کاربر مدیریتی ثبت نشده است.</p>@else
<div class="tablewrap"><table><thead><tr><th>نام</th><th>ایمیل</th><th>نقش</th><th>شرکت پخش</th><th>وضعیت</th><th>ویرایش کارشناس</th><th>عملیات</th></tr></thead><tbody>
@foreach($users as $user)
<tr>
<td><strong>{{ $user->name }}</strong></td><td>{{ $user->email }}</td>
<td><span class="pill {{ $user->isSystemAdmin() ? 'system' : '' }}">{{ $user->isSystemAdmin() ? 'مدیر سیستم' : 'کارشناس سایت' }}</span></td>
<td>{{ $user->isSystemAdmin() ? 'همه شرکت‌ها' : ($user->distributionCompanies->pluck('name')->join('، ') ?: 'بدون شرکت') }}</td>
<td><span class="pill {{ $user->is_active ? '' : 'off' }}">{{ $user->is_active ? 'فعال' : 'غیرفعال' }}</span></td>
<td>
@if($user->isCompanyAdmin())
<form class="edit" method="post" action="{{ route('user-access.update', $user) }}">@csrf @method('put')
<input name="name" value="{{ $user->name }}" maxlength="255" required aria-label="نام">
<input type="email" name="email" value="{{ $user->email }}" maxlength="255" required aria-label="ایمیل">
<label>شرکت‌های مجاز (انتخاب چندگانه)</label><select name="distribution_company_ids[]" multiple size="4" required aria-label="شرکت‌های پخش">@foreach($companies as $company)<option value="{{ $company->id }}" @selected($user->distributionCompanies->contains('id',$company->id))>{{ $company->name }}</option>@endforeach</select>
<input type="password" name="password" minlength="12" placeholder="رمز جدید؛ اختیاری" autocomplete="new-password" aria-label="رمز جدید">
<button class="btn btn-primary" type="submit">ذخیره تغییرات</button>
</form>
@else<span class="small">حساب اصلی؛ ویرایش از این صفحه غیرفعال است.</span>@endif
</td>
<td>@if($user->isCompanyAdmin())
<form class="inline" method="post" action="{{ route('user-access.toggle-status', $user) }}" onsubmit="return confirm('وضعیت حساب این کارشناس تغییر کند؟')">@csrf<button class="btn {{ $user->is_active ? 'btn-danger' : 'btn-primary' }}" type="submit">{{ $user->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}</button></form>
@else<span class="small">غیرقابل تغییر</span>@endif</td>
</tr>
@endforeach
</tbody></table></div>@endif
<p class="note">برای جلوگیری از قفل‌شدن سامانه، حساب‌های مدیر سیستم از این صفحه قابل ویرایش یا غیرفعال‌سازی نیستند. غیرفعال‌سازی کارشناس، ورود او را متوقف می‌کند و سوابق اطلاعاتی را حذف نمی‌کند.</p>
</section>
</main></div></div>
</body></html>