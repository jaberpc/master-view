<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>مدیریت ویزیتورها</title>
<style>@font-face {
    font-family: 'IranSans';
    src: url('/fonts/IRANSans-web.woff') format('woff');
    font-style: normal;
    font-weight: 400;
    font-display: swap;
}

@font-face {
    font-family: 'IranSans';
    src: url('/fonts/IranianSansBold.ttf') format('truetype');
    font-style: normal;
    font-weight: 700;
    font-display: swap;
}


*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#172033;font-family:'IranSans',Tahoma,Arial,sans-serif;font-size:14px}.top{background:#15243b;color:white;padding:18px 4%;display:flex;justify-content:space-between;align-items:center}.layout{display:flex;min-height:calc(100vh - 60px)}.sidebar{width:252px;flex:0 0 252px;background:white;border-left:1px solid #e2e8f0;padding:20px 14px}.main{flex:1;min-width:0}.wrap{max-width:1300px;margin:26px auto;padding:0 18px}.nav a{display:block;padding:11px 12px;margin:3px 0;border-radius:8px;color:#334155;text-decoration:none}.nav a.active,.nav a:hover{background:#eaf0ff;color:#1d4ed8}.nav-label{font-size:11px;color:#94a3b8;margin:18px 12px 7px}.card{background:white;border:1px solid #e2e8f0;border-radius:14px;padding:20px;margin-bottom:18px}.fields{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}label{display:block;font-size:12px;color:#475569;margin-bottom:6px}input,select{width:100%;padding:9px;border:1px solid #cbd5e1;border-radius:8px;font:inherit;background:#fff}button,.btn{border:0;border-radius:8px;padding:9px 13px;background:#1d4ed8;color:#fff;font:inherit;cursor:pointer;text-decoration:none;display:inline-block}.secondary{background:#475569}.danger{background:#b91c1c}.success{background:#ecfdf5;color:#166534;padding:12px;border-radius:9px;margin-bottom:14px}.errors{background:#fef2f2;color:#991b1b;padding:12px;border-radius:9px;margin-bottom:14px}.muted{color:#64748b;font-size:12px}.tablewrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:950px}th,td{text-align:right;padding:10px;border-bottom:1px solid #e5eaf1;vertical-align:middle}th{background:#f8fafc;color:#64748b;font-size:12px}.pill{border-radius:20px;padding:4px 9px;background:#ecfdf5;color:#166534;font-size:11px}.off{background:#f1f5f9;color:#475569}.edit-grid{display:grid;grid-template-columns:repeat(3,minmax(150px,1fr));gap:10px}.filters{display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:8px;align-items:end}.actions{display:flex;gap:5px;align-items:center}.small{font-size:11px;color:#64748b}.pagination{margin-top:16px}.table-tools{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin:12px 0}.table-tools form{display:flex;align-items:center;gap:8px}.table-tools select{width:auto;min-width:90px}.edit-details{min-width:115px}.edit-details summary{cursor:pointer;color:#1d4ed8;font-weight:700;white-space:nowrap}.edit-panel{min-width:600px;padding:14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;margin-top:8px}.edit-panel button{margin-top:10px}.tablewrap table{min-width:780px}@media(max-width:1000px){.fields{grid-template-columns:repeat(2,minmax(0,1fr))}.filters{grid-template-columns:1fr 1fr}}@media(max-width:850px){.layout{display:block}.sidebar{width:100%;padding:8px}.nav{display:flex;flex-wrap:wrap}.nav-label{width:100%;margin:8px}.wrap{margin:14px auto}}@media(max-width:560px){.fields,.filters{grid-template-columns:1fr}}
.sidebar{position:sticky;top:0;align-self:flex-start;height:calc(100vh - 60px);overflow-y:auto;flex:0 0 252px;width:252px}.sidebar .nav a,.sidebar .nav .disabled{display:flex;align-items:center;gap:6px;padding:11px 12px;margin:3px 0;border-radius:8px;text-decoration:none}.sidebar .nav a{color:#334155}.sidebar .nav a:hover,.sidebar .nav a.active{background:#eaf0ff;color:#1d4ed8}.sidebar .nav-label{font-size:11px;color:#94a3b8;margin:18px 12px 7px;font-weight:bold}@media(max-width:800px){.layout{display:block}.sidebar{position:relative;width:100%;height:auto;max-height:42vh;overflow-y:auto;flex:auto;border-left:0;border-bottom:1px solid #e2e8f0}}\n.top-account{display:flex;align-items:center;gap:12px}.top-user{font-size:12px;color:#cbd5e1}.top-account form{display:inline;margin:0}.top-logout{padding:8px 14px;min-width:64px}@media(max-width:520px){.top{gap:10px;padding:14px 4%;flex-wrap:wrap}.top-account{gap:8px}.top-user{max-width:145px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}}\n</style>
@include('partials.admin-shell-styles')</head>
<body>
@include('partials.top-header')
<div class="layout">
<aside class="sidebar"><div class="brand">مدیریت سامانه</div><nav class="nav">@include('partials.sidebar-links', ['active' => 'visitors'])</nav></aside>
<div class="main"><main class="wrap">
<h1 style="font-size:23px;margin-bottom:6px">مدیریت ویزیتورها</h1>
<p class="muted">ثبت و ویرایش اطلاعات ویزیتورها، اتصال به شرکت پخش و استان، جست‌وجو و کنترل وضعیت</p>
@if(session('success'))<div class="success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="errors">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<section class="card"><h2 style="font-size:16px;margin-top:0">ثبت ویزیتور جدید</h2>
<form method="post" action="{{ route('visitors.store') }}">@csrf
<div class="fields">
<div><label>شرکت پخش</label><select name="distribution_company_id" required><option value="">انتخاب شرکت</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected(old('distribution_company_id') == $company->id)>{{ $company->name }}{{ $company->is_active ? '' : ' (غیرفعال)' }}</option>@endforeach</select></div>
<div><label>استان</label><select name="province_id"><option value="">انتخاب استان (اختیاری)</option>@foreach($provinces as $province)<option value="{{ $province->id }}" @selected(old('province_id') == $province->id)>{{ $province->name }}</option>@endforeach</select></div>
<div><label>کد پرسنلی ویزیتور</label><input name="visitor_code" maxlength="50" required value="{{ old('visitor_code') }}" placeholder="مثلاً 370"></div>
<div><label>کد ویزیتور در گزارش</label><input name="report_visitor_code" maxlength="50" required value="{{ old('report_visitor_code') }}" placeholder="مثلاً 662"></div>
<div><label>نام</label><input name="first_name" maxlength="100" required value="{{ old('first_name') }}"></div>
<div><label>نام خانوادگی</label><input name="last_name" maxlength="100" required value="{{ old('last_name') }}"></div>
<div><label>کد ملی (اختیاری)</label><input name="national_id" inputmode="numeric" maxlength="10" value="{{ old('national_id') }}" autocomplete="off" placeholder="در صورت دسترسی وارد کنید"></div>
<div><label>شماره موبایل (اختیاری)</label><input name="mobile_number" inputmode="tel" maxlength="13" placeholder="09123456789" value="{{ old('mobile_number') }}" autocomplete="off"></div>
<div style="align-self:end"><button type="submit">ثبت و ایجاد حساب ورود</button></div>
</div></form></section>
<section class="card">
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
<h2 style="font-size:16px;margin:0">ورود گروهی ویزیتورها</h2>
<a class="btn secondary" href="{{ route('visitors.import-sample') }}">دانلود فایل نمونه Excel</a>
</div>
<p class="muted" style="line-height:2;margin:10px 0">فایل نمونه Excel را تکمیل و با فرمت XLSX یا CSV بارگذاری کنید. «کد پرسنلی ویزیتور» شناسه داخلی و «کد ویزیتور در گزارش» کدی است که خودتان از گزارش فروش وارد می‌کنید. کد شرکت پخش باید دقیقاً مطابق کد ثبت‌شده در سامانه باشد. نام استان، کد ملی و شماره موبایل اختیاری هستند. اطلاعات ورود ویزیتور در اولین فعال‌سازی تکمیل می‌شود.</p>
<form method="post" action="{{ route('visitors.import') }}" enctype="multipart/form-data" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap">
@csrf
<div style="min-width:260px;flex:1"><label>فایل تکمیل‌شده ویزیتورها (XLSX یا CSV)</label><input type="file" name="file" accept=".xlsx,.csv,.txt" required></div>
<button type="submit" onclick="return confirm('اطلاعات فایل بررسی شود و در صورت معتبر بودن همه ردیف‌ها ثبت شوند؟')">بررسی و ثبت گروهی</button>
</form>
<p class="small" style="margin-bottom:0">حداکثر ۵۰۰۰ ردیف و حجم ۱۰ مگابایت. اگر حتی یک ردیف خطا داشته باشد، هیچ ردیفی ثبت نمی‌شود. برای جلوگیری از ایجاد حساب تکراری، کد ویزیتور در هر شرکت یکتا است؛ کد ملی و شماره موبایل فقط در صورت ورود باید معتبر و یکتا باشند.</p>
</section>
<section class="card"><h2 style="font-size:16px;margin-top:0">جست‌وجو و فیلتر</h2>
<form method="get" action="{{ route('visitors.index') }}" class="filters">
<div><label>جست‌وجو در نام، کد سامانه، کد گزارش، شرکت یا استان</label><input name="q" value="{{ request('q') }}" placeholder="عبارت موردنظر را وارد کنید"></div>
<div><label>شرکت پخش</label><select name="distribution_company_id"><option value="">همه شرکت‌ها</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected(request('distribution_company_id') == $company->id)>{{ $company->name }}</option>@endforeach</select></div>
<div><label>استان</label><select name="province_id"><option value="">همه استان‌ها</option>@foreach($provinces as $province)<option value="{{ $province->id }}" @selected(request('province_id') == $province->id)>{{ $province->name }}</option>@endforeach</select></div>
<div><label>وضعیت</label><select name="status"><option value="">همه</option><option value="active" @selected(request('status') === 'active')>فعال</option><option value="inactive" @selected(request('status') === 'inactive')>غیرفعال</option></select></div>
<div class="actions"><button type="submit">اعمال فیلتر</button><a class="btn secondary" href="{{ route('visitors.index') }}">پاک‌کردن</a></div>
<input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
<input type="hidden" name="sort" value="{{ request('sort', 'name') }}">
<input type="hidden" name="direction" value="{{ request('direction', 'asc') }}">
</form></section>
<section class="card"><div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><h2 style="font-size:16px;margin:0">فهرست ویزیتورها ({{ number_format($visitors->total()) }})</h2><a class="btn secondary" href="{{ route('visitors.export', request()->query()) }}">خروجی اکسل</a></div>
<div class="table-tools">
<span class="muted">نمایش {{ number_format($visitors->firstItem() ?? 0) }} تا {{ number_format($visitors->lastItem() ?? 0) }} از {{ number_format($visitors->total()) }} ویزیتور</span>
<form method="get" action="{{ route('visitors.index') }}">
@foreach(request()->except('per_page', 'page') as $key => $value)
@if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
@endforeach
<label for="per_page">تعداد در هر صفحه</label>
<select id="per_page" name="per_page" onchange="this.form.submit()">
@foreach([25,50,100,200] as $size)<option value="{{ $size }}" @selected((int)request('per_page',25) === $size)>{{ $size }}</option>@endforeach
</select>
<noscript><button type="submit">اعمال</button></noscript>
</form>
</div>
@if($visitors->isEmpty())<p class="muted">موردی برای نمایش وجود ندارد.</p>@else
<div class="tablewrap"><table><thead><tr>
<th><a href="{{ route('visitors.index', array_merge(request()->query(), ['sort'=>'visitor_code','direction'=>request('sort')==='visitor_code' && request('direction')!=='desc'?'desc':'asc','page'=>1])) }}">کد پرسنلی ویزیتور</a></th>
<th><a href="{{ route('visitors.index', array_merge(request()->query(), ['sort'=>'report_visitor_code','direction'=>request('sort')==='report_visitor_code' && request('direction')!=='desc'?'desc':'asc','page'=>1])) }}">کد گزارش</a></th>
<th><a href="{{ route('visitors.index', array_merge(request()->query(), ['sort'=>'name','direction'=>request('sort')==='name' && request('direction')!=='desc'?'desc':'asc','page'=>1])) }}">نام و نام خانوادگی</a></th>
<th>شرکت پخش</th><th>استان</th><th>وضعیت</th><th>آخرین ورود</th><th>ویرایش</th><th>وضعیت</th><th>حذف</th>
</tr></thead><tbody>
@foreach($visitors as $visitor)
<tr>
<td><strong>{{ $visitor->visitor_code }}</strong></td>
<td>{{ $visitor->report_visitor_code ?? '—' }}</td>
<td>{{ $visitor->first_name }} {{ $visitor->last_name }}</td>
<td>{{ $visitor->distributionCompany?->name }}</td>
<td>{{ $visitor->province?->name ?? '—' }}</td>
<td><span class="pill {{ $visitor->is_active ? '' : 'off' }}">{{ $visitor->is_active ? 'فعال' : 'غیرفعال' }}</span></td>
<td>@if($visitor->user?->last_login_at)<time datetime="{{ $visitor->user->last_login_at->copy()->utc()->toIso8601String() }}" data-jalali-datetime>{{ $visitor->user->last_login_at->copy()->utc()->format('Y-m-d H:i:s') }}</time>@else هرگز وارد نشده @endif</td>
<td><details class="edit-details"><summary>ویرایش اطلاعات</summary><div class="edit-panel">
<form method="post" action="{{ route('visitors.update',$visitor) }}">@csrf @method('put')
<div class="edit-grid">
<div><label>شرکت پخش</label><select name="distribution_company_id" required>@foreach($companies as $company)<option value="{{ $company->id }}" @selected($visitor->distribution_company_id == $company->id)>{{ $company->name }}</option>@endforeach</select></div>
<div><label>استان</label><select name="province_id"><option value="">بدون استان</option>@foreach($provinces as $province)<option value="{{ $province->id }}" @selected($visitor->province_id == $province->id)>{{ $province->name }}</option>@endforeach
@if($visitor->province && !$visitor->province->is_active)<option value="{{ $visitor->province_id }}" selected>{{ $visitor->province->name }} (غیرفعال فعلی)</option>@endif</select></div>
<div><label>کد پرسنلی ویزیتور</label><input name="visitor_code" value="{{ $visitor->visitor_code }}" maxlength="50" required></div>
<div><label>کد ویزیتور در گزارش</label><input name="report_visitor_code" value="{{ $visitor->report_visitor_code }}" maxlength="50" required></div>
<div><label>نام</label><input name="first_name" value="{{ $visitor->first_name }}" maxlength="100" required></div>
<div><label>نام خانوادگی</label><input name="last_name" value="{{ $visitor->last_name }}" maxlength="100" required></div>
<div><label>کد ملی (اختیاری)</label><input name="national_id" value="{{ $visitor->national_id }}" maxlength="10" inputmode="numeric" autocomplete="off"></div>
<div><label>شماره موبایل (اختیاری)</label><input name="mobile_number" value="{{ $visitor->mobile_number }}" maxlength="13" inputmode="tel" autocomplete="off"></div>
</div><button type="submit">ذخیره تغییرات</button></form></div></details></td>
<td><form method="post" action="{{ route('visitors.toggle-status',$visitor) }}" onsubmit="return confirm('وضعیت ویزیتور تغییر کند؟')">@csrf<button class="{{ $visitor->is_active ? 'danger' : 'secondary' }}">{{ $visitor->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}</button></form></td>
<td><form method="post" action="{{ route('visitors.destroy',$visitor) }}" onsubmit="return confirm('این ویزیتور به‌صورت نرم حذف و حساب ورودش غیرفعال شود؟ سوابق فروش حفظ می‌شوند.')">@csrf @method('delete')<button class="danger" type="submit">حذف ویزیتور</button></form></td>
</tr>
@endforeach
</tbody></table></div>
<div class="pagination">{{ $visitors->onEachSide(1)->links() }}</div>
@endif
<p class="small">برای کاهش نمایش اطلاعات حساس، کد ملی و شماره موبایل در جدول اصلی نمایش داده نمی‌شوند و فقط در فرم ویرایش در دسترس مدیر مجاز هستند. کد ملی و موبایل رمزنگاری می‌شوند؛ حساب ورود ویزیتور با این اطلاعات همگام است. حذف ویزیتور به‌صورت نرم انجام می‌شود؛ حساب ورود غیرفعال و سوابق فروش حفظ می‌شوند.</p>
</section>
</section>
</main></div></div>@include('partials.jalali-date-picker')
</body></html>