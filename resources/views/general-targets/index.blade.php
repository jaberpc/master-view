<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>تارگت</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#172033;font-family:Tahoma,Arial,sans-serif;font-size:14px}.top{background:#15243b;color:#fff;padding:18px 4%;display:flex;justify-content:space-between}.layout{display:flex;min-height:calc(100vh - 60px)}.sidebar{position:sticky;top:0;align-self:flex-start;width:252px;flex:0 0 252px;height:calc(100vh - 60px);overflow:auto;background:#fff;border-left:1px solid #e2e8f0;padding:20px 14px}.main{flex:1;min-width:0}.wrap{max-width:1180px;margin:28px auto;padding:0 18px}.nav a{display:block;padding:11px 12px;margin:3px 0;border-radius:8px;color:#334155;text-decoration:none;line-height:1.7}.nav a.active,.nav a:hover{background:#eaf0ff;color:#1d4ed8}.nav-label{font-size:11px;color:#94a3b8;margin:18px 12px 7px}.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px;margin-bottom:18px}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.fields{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}label{display:block;font-size:12px;color:#475569;margin-bottom:6px}input,select{width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:10px;background:#fff;font:inherit}button,.btn{border:0;border-radius:8px;padding:10px 15px;background:#1d4ed8;color:#fff;font:inherit;cursor:pointer;text-decoration:none;display:inline-block}.secondary{background:#475569}.success{background:#ecfdf5;color:#166534;padding:12px;border-radius:9px;margin-bottom:16px}.errors{background:#fef2f2;color:#991b1b;padding:12px;border-radius:9px;margin-bottom:16px}.muted,.small{color:#64748b;font-size:12px}.target{border:1px solid #e2e8f0;border-radius:10px;padding:16px;margin-top:12px}.row{display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap}.pill{border-radius:20px;padding:5px 10px;background:#fef3c7;color:#92400e;font-size:11px}.active{background:#dcfce7;color:#166534}.inactive{background:#e2e8f0;color:#475569}.table{width:100%;border-collapse:collapse}.table td,.table th{text-align:right;padding:9px;border-bottom:1px solid #e5eaf1}.table th{font-size:12px;color:#64748b;background:#f8fafc}.filters{display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:10px;align-items:end}@media(max-width:850px){.layout{display:block}.sidebar{position:relative;width:100%;height:auto;max-height:36vh;overflow:auto}.grid,.fields,.filters{grid-template-columns:1fr}.wrap{margin:18px auto}}
</style></head>
<body>
@include('partials.top-header')
<div class="layout"><aside class="sidebar"><div style="font-weight:bold;padding:8px 12px 20px">مدیریت سامانه</div><nav class="nav">@include('partials.sidebar-links', ['active' => 'general-targets'])</nav></aside>
<div class="main"><main class="wrap">
<div class="row" style="margin-bottom:18px"><div><h1 style="font-size:23px;margin:0 0 6px">تارگت</h1><div class="muted">تعریف تارگت عمومی کارتن برای ویزیتورهای شرکت پخش</div></div></div>
@if(session('success'))<div class="success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="errors">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<section class="card"><h2 style="margin-top:0;font-size:17px">تعریف تارگت جدید</h2>
<form method="post" action="{{ route('general-targets.store') }}">@csrf
<div class="fields">
<div><label>نام تارگت</label><input name="title" maxlength="180" required placeholder="مثلاً تارگت فروش زمستان"></div>
<div><label>شرکت پخش</label><select name="distribution_company_id" required><option value="">انتخاب شرکت پخش</option>@foreach($companies as $company)<option value="{{ $company->id }}">{{ $company->name }}</option>@endforeach</select></div>
<div><label>نوع تارگت</label><select name="target_type" required><option value="carton">کارتن</option></select></div>
<div style="align-self:end"><button type="submit">ایجاد تارگت و آماده‌سازی فایل</button></div>
</div>
</form><p class="small">پس از ایجاد، فایل اکسل ویزیتورهای فعال شرکت پخش تولید می‌شود. تا بارگذاری فایل تکمیل‌شده، هیچ تارگتی برای کاربران فعال نخواهد شد.</p></section>
<section class="card"><h2 style="margin-top:0;font-size:17px">جستجو و فیلتر تارگت‌ها</h2>
<form method="get" class="filters"><div><label>جستجو</label><input name="q" value="{{ request('q') }}" placeholder="نام تارگت یا شرکت پخش"></div>
<div><label>شرکت پخش</label><select name="distribution_company_id"><option value="">همه شرکت‌ها</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected(request('distribution_company_id') == $company->id)>{{ $company->name }}</option>@endforeach</select></div>
<div><label>وضعیت</label><select name="status"><option value="">همه وضعیت‌ها</option><option value="awaiting_file" @selected(request('status')==='awaiting_file')>منتظر فایل نهایی</option><option value="active" @selected(request('status')==='active')>فعال</option><option value="inactive" @selected(request('status')==='inactive')>غیرفعال</option></select></div>
<button type="submit">جستجو</button></form>
@forelse($targets as $target)
<div class="target">
<div class="row"><div><strong>{{ $target->title }}</strong><div class="small">{{ $target->distributionCompany->name }} · نوع: کارتن · ایجاد: {{ $target->created_at->format('Y/m/d H:i') }}</div></div>
<span class="pill {{ $target->status==='active'?'active':($target->status==='inactive'?'inactive':'') }}">{{ $target->status==='awaiting_file'?'منتظر فایل نهایی':($target->status==='active'?'فعال':($target->status==='inactive'?'غیرفعال':'پیش‌نویس')) }}</span></div>
@if($target->status==='awaiting_file')
<div class="row" style="margin-top:14px"><div class="small">تعداد ویزیتورهای فعال فعلی شرکت: {{ \App\Models\Visitor::where('distribution_company_id',$target->distribution_company_id)->where('is_active',true)->whereNull('deleted_at')->count() }}</div><a class="btn" href="{{ route('general-targets.template',$target) }}">دانلود فایل اکسل ویزیتورها</a></div>
<form method="post" enctype="multipart/form-data" action="{{ route('general-targets.final-file',$target) }}" style="margin-top:14px">@csrf<label>بارگذاری فایل اکسل نهایی تکمیل‌شده</label><div class="row"><input style="max-width:420px" type="file" name="file" accept=".xlsx,.csv" required><button type="submit">بررسی و فعال‌سازی تارگت</button></div><div class="small">فقط ویزیتورهای فعال همین شرکت و شناسه‌های موجود در فایل پذیرفته می‌شوند. تعداد کارتن باید بیشتر از صفر باشد.</div></form>
@else
<div class="small" style="margin-top:12px">تخصیص‌یافته به {{ $target->allocations->count() }} ویزیتور · مجموع هدف: {{ number_format((float)$target->allocations->sum('target_cartons'),3) }} کارتن · فایل نهایی: {{ $target->imports->last()?->original_filename ?? '—' }}</div>
<form method="post" action="{{ route('general-targets.toggle-status',$target) }}" style="margin-top:12px" onsubmit="return confirm('وضعیت تارگت تغییر کند؟ سوابق حفظ می‌شوند و در حالت غیرفعال ثبت فروش جدید متوقف می‌شود.')">@csrf<button class="{{ $target->status==='active'?'secondary':'' }}" type="submit">{{ $target->status==='active'?'غیرفعال‌سازی تارگت':'فعال‌سازی مجدد تارگت' }}</button></form>
@endif
</div>
@empty<div class="muted" style="padding:18px 0">تارگتی مطابق فیلترها پیدا نشد.</div>@endforelse
<div style="margin-top:16px">{{ $targets->links() }}</div>
</section></main></div></div>
</body></html>