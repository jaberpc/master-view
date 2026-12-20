<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>مدیریت شرکت‌های پخش</title>
<style>
@font-face{font-family:'IranSans';src:url('/fonts/IRANSans-web.woff') format('woff');font-style:normal;font-weight:400;font-display:swap}
@font-face{font-family:'IranSans';src:url('/fonts/IranianSansBold.ttf') format('truetype');font-style:normal;font-weight:700;font-display:swap}
*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#172033;font-family:'IranSans',Tahoma,Arial,sans-serif;font-size:14px}.top{background:#15243b;color:white;padding:18px 4%;display:flex;justify-content:space-between;align-items:center}.top strong{font-size:18px}.top form{display:inline}.layout{display:flex;min-height:calc(100vh - 60px)}.sidebar{width:252px;flex:0 0 252px;background:#fff;border-left:1px solid #e2e8f0;padding:20px 14px}.brand{font-weight:bold;font-size:15px;padding:8px 12px 20px}.nav-label{font-size:11px;color:#94a3b8;margin:18px 12px 7px;font-weight:bold}.nav a{display:flex;padding:11px 12px;margin:3px 0;border-radius:8px;color:#334155;text-decoration:none}.nav a:hover,.nav a.active{background:#eaf0ff;color:#1d4ed8}.main{flex:1;min-width:0}.wrap{max-width:1180px;margin:28px auto;padding:0 18px}.head{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}.muted,.small{color:#64748b;font-size:12px}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.card{background:white;border:1px solid #e2e8f0;border-radius:14px;padding:20px;margin-bottom:18px}.card h2{font-size:16px;margin:0 0 16px}.fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}label{display:block;font-size:12px;color:#475569;margin-bottom:6px}input{width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:10px;background:white;font:inherit}button,.btn{border:0;border-radius:8px;padding:10px 16px;background:#1d4ed8;color:white;font:inherit;cursor:pointer;text-decoration:none;display:inline-block}.secondary{background:#475569}.danger{background:#b91c1c}.success{background:#ecfdf5;color:#166534;border:1px solid #bbf7d0;padding:12px;border-radius:9px;margin-bottom:16px}.errors{background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:12px;border-radius:9px;margin-bottom:16px}.tablewrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:700px}th,td{text-align:right;border-bottom:1px solid #e5eaf1;padding:12px 9px;vertical-align:middle}th{font-size:12px;color:#64748b;background:#f8fafc}.pill{border-radius:20px;padding:4px 9px;background:#ecfdf5;color:#166534;font-size:11px}.off{background:#f1f5f9;color:#475569}.inline{display:inline}.edit{min-width:260px}.edit input{margin-bottom:6px;padding:7px;font-size:12px}@media(max-width:850px){.layout{display:block}.sidebar{width:100%;padding:8px 12px;border-left:0;border-bottom:1px solid #e2e8f0}.brand{display:none}.nav{display:flex;flex-wrap:wrap}.nav-label{width:100%;margin:8px}.nav a{padding:8px 10px;font-size:12px}}@media(max-width:760px){.grid,.fields{grid-template-columns:1fr}.head{align-items:flex-start;gap:12px;flex-direction:column}.top{padding:14px 18px}}
</style></head>
<body>
<header class="top"><strong>رصد فروش تارگت محصولات</strong><div><span style="font-size:12px;color:#cbd5e1;margin-left:12px">{{ auth()->user()->name }}</span><form method="post" action="{{ route('logout') }}">@csrf<button class="secondary">خروج</button></form></div></header>
<div class="layout">
<aside class="sidebar"><div class="brand">مدیریت سامانه</div><nav class="nav">
<a href="{{ route('product-targets.index') }}">▦ داشبورد / مدیریت تارگت</a>
<div class="nav-label">اطلاعات پایه</div><a class="active" href="{{ route('distribution-companies.index') }}">▤ شرکت‌های پخش</a>
</nav></aside>
<div class="main"><main class="wrap">
<div class="head"><div><h1 style="font-size:23px;margin:0 0 6px">مدیریت شرکت‌های پخش</h1><div class="muted">ثبت، ویرایش و کنترل وضعیت شرکت‌های پخش</div></div><a class="btn secondary" href="{{ route('product-targets.index') }}">بازگشت به داشبورد</a></div>
@if(session('success'))<div class="success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="errors">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<section class="card"><h2>ثبت شرکت پخش جدید</h2><form method="post" action="{{ route('distribution-companies.store') }}">@csrf<div class="fields">
<div><label>کد شرکت (انگلیسی)</label><input name="code" value="{{ old('code') }}" maxlength="50" required placeholder="مثلاً MAZANDARAN"></div>
<div><label>نام شرکت پخش</label><input name="name" value="{{ old('name') }}" maxlength="150" required placeholder="نام شرکت"></div>
<div><button type="submit">ثبت شرکت</button></div></div></form></section>
<section class="card"><h2>فهرست شرکت‌های پخش</h2>
@if($companies->isEmpty())<p class="muted">هنوز شرکتی ثبت نشده است.</p>@else
<div class="tablewrap"><table><thead><tr><th>کد</th><th>نام شرکت</th><th>ویزیتورها</th><th>کاربران متصل</th><th>وضعیت</th><th>ویرایش اطلاعات</th><th>عملیات</th></tr></thead><tbody>
@foreach($companies as $company)
<tr><td><strong>{{ $company->code }}</strong></td><td>{{ $company->name }}</td><td>{{ $company->visitors_count }}</td><td>{{ $company->users_count }}</td><td><span class="pill {{ $company->is_active ? '' : 'off' }}">{{ $company->is_active ? 'فعال' : 'غیرفعال' }}</span></td>
<td><form class="edit" method="post" action="{{ route('distribution-companies.update',$company) }}">@csrf @method('put')<input name="code" value="{{ $company->code }}" maxlength="50" required aria-label="کد شرکت"><input name="name" value="{{ $company->name }}" maxlength="150" required aria-label="نام شرکت"><button type="submit">ذخیره ویرایش</button></form></td>
<td><form class="inline" method="post" action="{{ route('distribution-companies.toggle-status',$company) }}" onsubmit="return confirm('وضعیت این شرکت تغییر کند؟')">@csrf<button class="{{ $company->is_active ? 'danger' : 'secondary' }}" type="submit">{{ $company->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}</button></form></td></tr>
@endforeach
</tbody></table></div>@endif
<p class="small" style="margin-top:14px">برای حفظ ارتباط تارگت‌ها، فروش‌ها و کاربران، حذف فیزیکی شرکت در این صفحه وجود ندارد. غیرفعال‌سازی، دسترسی عملیاتی شرکت را متوقف می‌کند اما سوابق را نگه می‌دارد.</p>
</section></main></div></div></body></html>