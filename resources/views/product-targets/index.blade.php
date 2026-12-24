<!doctype html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>مدیریت تارگت محصول</title>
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


*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#172033;font-family:'IranSans',Tahoma,Arial,sans-serif;font-size:14px}.top{background:#15243b;color:white;padding:18px 4%;display:flex;justify-content:space-between;align-items:center}.top strong{font-size:18px}.wrap{max-width:1180px;margin:28px auto;padding:0 18px}.head{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}.muted{color:#64748b;font-size:12px}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.card{background:white;border:1px solid #e2e8f0;border-radius:14px;padding:20px;margin-bottom:18px}.card h2{font-size:16px;margin:0 0 16px}.fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}label{display:block;font-size:12px;color:#475569;margin-bottom:6px}input,select{width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:10px;background:white;font:inherit}button,.btn{border:0;border-radius:8px;padding:10px 16px;background:#1d4ed8;color:white;font:inherit;cursor:pointer;text-decoration:none;display:inline-block}.secondary{background:#475569}.danger{background:#b91c1c;padding:7px 10px;font-size:12px}.full{grid-column:1/-1}.success{background:#ecfdf5;color:#166534;border:1px solid #bbf7d0;padding:12px;border-radius:9px;margin-bottom:16px}.errors{background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:12px;border-radius:9px;margin-bottom:16px}.tablewrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:720px}th,td{text-align:right;border-bottom:1px solid #e5eaf1;padding:12px 9px;vertical-align:middle}th{font-size:12px;color:#64748b;background:#f8fafc}.pill{border-radius:20px;padding:4px 9px;background:#ecfdf5;color:#166534;font-size:11px}.closed{background:#f1f5f9;color:#475569}.history{font-size:12px;color:#475569;line-height:2}.history form{display:inline}.small{font-size:11px;color:#64748b}.bar{height:7px;background:#e2e8f0;border-radius:9px;overflow:hidden;margin-top:7px}.bar span{display:block;height:100%;background:#2563eb}@media(max-width:760px){.grid,.fields{grid-template-columns:1fr}.head{align-items:flex-start;gap:12px;flex-direction:column}.top{padding:14px 18px}}
.layout{display:flex;min-height:calc(100vh - 60px)}.sidebar{width:252px;flex:0 0 252px;background:#fff;border-left:1px solid #e2e8f0;padding:20px 14px}.sidebar .brand{font-weight:bold;font-size:15px;padding:8px 12px 20px;color:#172033}.nav-label{font-size:11px;color:#94a3b8;margin:18px 12px 7px;font-weight:bold}.nav a,.nav .disabled{display:flex;align-items:center;gap:10px;padding:11px 12px;margin:3px 0;border-radius:8px;color:#334155;text-decoration:none}.nav a:hover,.nav a.active{background:#eaf0ff;color:#1d4ed8}.nav .disabled{color:#a1aab8;font-size:13px}.nav .soon{font-size:10px;margin-right:auto;color:#94a3b8}.main{flex:1;min-width:0}.anchor{scroll-margin-top:18px}@media(max-width:850px){.layout{display:block}.sidebar{width:100%;padding:8px 12px;border-left:0;border-bottom:1px solid #e2e8f0}.sidebar .brand{display:none}.nav{display:flex;flex-wrap:wrap;gap:2px}.nav-label{width:100%;margin:8px 8px 2px}.nav a,.nav .disabled{padding:8px 10px;font-size:12px}}.sidebar{position:sticky;top:0;align-self:flex-start;height:calc(100vh - 60px);overflow-y:auto;flex:0 0 252px;width:252px}.sidebar .nav a,.sidebar .nav .disabled{display:flex;align-items:center;gap:6px;padding:11px 12px;margin:3px 0;border-radius:8px;text-decoration:none}.sidebar .nav a{color:#334155}.sidebar .nav a:hover,.sidebar .nav a.active{background:#eaf0ff;color:#1d4ed8}.sidebar .nav-label{font-size:11px;color:#94a3b8;margin:18px 12px 7px;font-weight:bold}@media(max-width:800px){.layout{display:block}.sidebar{position:relative;width:100%;height:auto;max-height:42vh;overflow-y:auto;flex:auto;border-left:0;border-bottom:1px solid #e2e8f0}}\n.top-account{display:flex;align-items:center;gap:12px}.top-user{font-size:12px;color:#cbd5e1}.top-account form{display:inline;margin:0}.top-logout{padding:8px 14px;min-width:64px}@media(max-width:520px){.top{gap:10px;padding:14px 4%;flex-wrap:wrap}.top-account{gap:8px}.top-user{max-width:145px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}}\n</style>
@include('partials.admin-shell-styles')</head>
<body>
@include('partials.top-header')
<div class="layout">
<aside class="sidebar"><div class="brand">مدیریت سامانه</div><nav class="nav">@include('partials.sidebar-links', ['active' => 'dashboard'])</nav></aside><div class="main">
<main class="wrap" id="dashboard">
<div class="head"><div><h1 style="font-size:23px;margin:0 0 6px">مدیریت تارگت محصول</h1><div class="muted">تعریف بازه، ثبت هدف، بارگذاری فروش روزانه و مشاهده عملکرد تجمعی</div></div></div>
@if(session('success'))<div class="success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="errors">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<div class="grid">
<section class="card"><h2>مدیریت محصولات</h2><p class="muted">ثبت و ویرایش محصولات در صفحه مستقل انجام می‌شود.</p><a class="btn" href="{{ route('products.index') }}">ورود به مدیریت محصولات</a></section>
<section class="card anchor" id="targets"><h2>تعریف تارگت تک‌محصولی</h2><p class="muted">هدف هر ویزیتور پس از ثبت تارگت از طریق فایل تخصیص تعیین می‌شود. برند از روی محصول انتخابی مشخص خواهد شد.</p>
<form method="post" action="{{ route('product-targets.store') }}">@csrf
<div class="fields"><div><label>شرکت پخش</label><select name="distribution_company_id" required><option value="">انتخاب شرکت</option>@foreach($companies as $company)<option value="{{ $company->id }}">{{ $company->name }}</option>@endforeach</select></div>
<div><label>محصول</label><select name="product_id" required><option value="">انتخاب محصول</option>@foreach($products as $product)<option value="{{ $product->id }}" data-company-id="{{ $product->distribution_company_id }}">{{ $product->name }} — {{ $product->brand->persian_name }} ({{ $product->brand->english_name }})</option>@endforeach</select></div>
<div class="full"><label>عنوان تارگت</label><input name="title" placeholder="مثلاً تارگت آکشن هفته اول" required></div>
<div><label>پاداش هر ویزیتور (تومان)</label><input type="number" step="1" min="0" name="reward_amount" value="0" required></div>
<div><label for="start_date_jalali">از تاریخ (شمسی)</label><input id="start_date_jalali" type="text" inputmode="numeric" autocomplete="off" placeholder="۱۴۰۵/۰۹/۲۸" data-jalali-picker required><input type="hidden" name="start_date" data-gregorian-value></div>
<div><label for="end_date_jalali">تا تاریخ (شمسی)</label><input id="end_date_jalali" type="text" inputmode="numeric" autocomplete="off" placeholder="۱۴۰۵/۱۰/۳۰" data-jalali-picker required><input type="hidden" name="end_date" data-gregorian-value></div>
<div class="full"><button type="submit">ثبت تارگت</button></div></div></form></section>
</div>
<section class="card anchor" id="targets-list">
<h2>مرکز بارگذاری و سوابق فروش تارگت‌های برندمحور</h2>
<form method="get" action="{{ route('product-targets.index') }}" style="display:flex;gap:8px;margin:12px 0">
<input name="q" value="{{ request('q') }}" placeholder="جستجو بر اساس عنوان تارگت، برند یا شرکت پخش">
<button type="submit">جستجو</button>
<a class="btn secondary" href="{{ route('product-targets.index') }}">پاک‌کردن</a>
</form>
<form method="post" enctype="multipart/form-data" action="{{ route('general-target-sales.import') }}" class="card" style="background:#f8fafc">
@csrf
<p class="muted">فایل اکسل نهایی را انتخاب کنید. ستون‌های «کد ویزیتور»، «برند»، «فروش کارتن خالص» و «پوشش ماه / پوشش مشتری» خوانده می‌شوند. برای هر برند، تارگت موردنظر را انتخاب کنید؛ اگر هر دو نوع را انتخاب کنید، هر شاخص جداگانه ثبت می‌شود.</p>
<div style="margin:12px 0"><label>فایل فروش (XLSX یا CSV)</label><input type="file" name="file" accept=".xlsx,.csv" required></div>
<strong>تارگت‌های فعال قابل انتخاب</strong>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:8px;margin:10px 0">
@forelse($generalTargets as $generalTarget)
<label style="display:flex;gap:8px;align-items:flex-start;border:1px solid #dbe3ee;border-radius:8px;padding:10px;background:white">
<input type="checkbox" name="target_ids[]" value="{{ $generalTarget->id }}" style="width:auto;margin-top:4px">
<span><strong>{{ $generalTarget->title }}</strong><br><span class="small">{{ $generalTarget->brand?->persian_name ?? $generalTarget->brand?->name }} — {{ $generalTarget->target_type === 'coverage' ? 'پوشش مشتری' : 'کارتن' }} — {{ $generalTarget->distributionCompany->name }}</span><br><span class="small">آخرین بروزرسانی فروش: {{ $generalTarget->last_sales_imported_at?->diffForHumans() ?? 'هنوز بارگذاری نشده' }}</span></span>
</label>
@empty
<p class="muted">تارگت فعال برندمحور برای این دسترسی پیدا نشد.</p>
@endforelse
</div>
<button type="submit" onclick="return confirm('فایل فقط در صورت معتبر بودن تمام ردیف‌ها ثبت می‌شود. ادامه می‌دهید؟')">اعتبارسنجی و ثبت کامل فایل</button>
</form>
<h3 style="font-size:15px;margin-top:20px">سوابق بارگذاری تارگت‌های برندمحور</h3>
<div class="tablewrap"><table><thead><tr><th>تارگت / برند</th><th>شرکت</th><th>آخرین بروزرسانی</th><th>سوابق فایل</th></tr></thead><tbody>
@forelse($generalTargets as $generalTarget)
<tr><td><strong>{{ $generalTarget->title }}</strong><div class="small">{{ $generalTarget->brand?->persian_name ?? $generalTarget->brand?->name }} · {{ $generalTarget->target_type === 'coverage' ? 'پوشش مشتری' : 'کارتن' }}</div></td>
<td>{{ $generalTarget->distributionCompany->name }}</td>
<td>{{ $generalTarget->last_sales_imported_at?->diffForHumans() ?? 'هنوز بارگذاری نشده' }}</td>
<td class="history">
@forelse($generalTarget->imports->sortByDesc('id') as $salesImport)
<div>• {{ $salesImport->original_filename }} — {{ $salesImport->row_count }} ردیف — {{ $salesImport->imported_at?->diffForHumans() }} — {{ ['completed' => 'فعال در محاسبه', 'voided' => 'باطل‌شده', 'superseded' => 'جایگزین‌شده'][$salesImport->status] ?? $salesImport->status }}
@if($salesImport->status === 'completed')
<form method="post" action="{{ route('general-target-sales.imports.void', $salesImport) }}" onsubmit="return confirm('این بارگذاری از محاسبه فروش خارج شود؟')">@csrf<input name="reason" required minlength="5" maxlength="500" placeholder="دلیل ابطال" style="width:160px;padding:5px;font-size:11px"><button class="danger" type="submit">ابطال</button></form>
@endif
@if($salesImport->void_reason)<div class="small">علت ابطال: {{ $salesImport->void_reason }}</div>@endif
</div>
@empty <span class="small">بدون سابقه فروش</span> @endforelse
</td></tr>
@empty <tr><td colspan="4">تارگتی یافت نشد.</td></tr> @endforelse
</tbody></table></div>
</section>
<section class="card"><h2>مسیر قدیمی بارگذاری فروش محصولات (Legacy)</h2><p class="muted">این بخش برای سازگاری حفظ شده است؛ بارگذاری فروش تارگت‌های برندمحور را از مرکز بالای صفحه انجام دهید.</p>
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><h2 style="margin:0">تارگت‌های ثبت‌شده و بارگذاری فروش</h2><a class="btn secondary" href="{{ route('product-targets.import-sample') }}">دانلود فایل نمونه فروش (CSV)</a></div>
<p class="small" style="margin:10px 0 16px">فایل نمونه را در Excel باز کنید و برای هر ویزیتور یک ردیف وارد کنید. کد ویزیتور باید در شرکت پخش همین تارگت ثبت و فعال باشد؛ کد کالا نیز در صورت درج باید با محصول تارگت یکسان باشد.</p>
@if($targets->isEmpty())<p class="muted">هنوز تارگتی ثبت نشده است.</p>@else
<div class="tablewrap"><table><thead><tr><th>عنوان / محصول</th><th>شرکت پخش</th><th>بازه</th><th>تخصیص ویزیتورها</th><th>پاداش هر نفر</th><th>فروش تجمعی</th><th>درصد تحقق</th><th>بارگذاری روزانه</th></tr></thead><tbody>
@foreach($targets as $target)
@php($percent = $target->target_quantity > 0 ? min(100, ($target->cumulative_sales / $target->target_quantity) * 100) : 0)
@php($open = $target->is_active && now()->toDateString() >= $target->start_date->toDateString() && now()->toDateString() <= $target->end_date->toDateString())
<tr><td><strong>{{ $target->title }}</strong><div class="small">{{ $target->product->name }} ({{ $target->product->code }})</div></td>
<td>{{ $target->distributionCompany->name }}</td><td><time data-jalali-date datetime="{{ $target->start_date->format('Y-m-d') }}">{{ $target->start_date->format('Y/m/d') }}</time> تا <time data-jalali-date datetime="{{ $target->end_date->format('Y-m-d') }}">{{ $target->end_date->format('Y/m/d') }}</time></td>
<td>{{ number_format($target->allocations->count()) }} ویزیتور<br><span class="small">@if($target->is_active)تخصیص نهایی شده@elseدر انتظار فایل تخصیص@endif</span></td><td>{{ number_format((float)$target->reward_amount) }} تومان</td><td><strong>{{ number_format((float)$target->cumulative_sales, 3) }}</strong></td>
<td>{{ number_format($percent, 1) }}%<div class="bar"><span style="width:{{ $percent }}%"></span></div></td>
<td>@if(!$target->is_active)<a class="btn secondary" href="{{ route('product-targets.allocation-template',$target) }}">دریافت فایل تخصیص اهداف</a><form style="margin-top:8px" method="post" enctype="multipart/form-data" action="{{ route('product-targets.allocation-file',$target) }}">@csrf<input type="file" name="file" accept=".xlsx,.csv" required style="font-size:11px;padding:6px"><button style="margin-top:6px" type="submit">ثبت فایل تخصیص و فعال‌سازی</button></form>@elseif($open)<span class="pill">فعال</span><form style="margin-top:8px" method="post" enctype="multipart/form-data" action="{{ route('product-targets.import',$target) }}">@csrf<input type="file" name="files[]" accept=".xlsx,.csv,.txt" multiple required style="font-size:11px;padding:6px"><div class="small" style="margin-top:4px">حداکثر ۵ فایل در هر نوبت؛ هر فایل جداگانه بررسی و ثبت می‌شود.</div><button style="margin-top:6px" type="submit">بارگذاری فایل‌ها</button></form>@else<span class="pill closed">بسته / خارج از بازه</span>@endif</td></tr>
<tr><td colspan="8"><div class="history"><strong>سوابق بارگذاری:</strong>
@forelse($target->import_history as $import)
<div>• {{ $import->original_filename }} — <time data-jalali-datetime datetime="{{ $import->imported_at?->format('Y-m-d\TH:i:s') }}">{{ $import->imported_at?->format('Y/m/d H:i') }}</time> — {{ number_format($import->sales->sum('quantity'),3) }} کارتن — وضعیت: {{ $import->status }}
@if($import->status === 'completed' && (auth()->user()->isSystemAdmin() || auth()->user()->isCompanyAdmin()))
<form method="post" action="{{ route('product-target-imports.void',$import) }}" onsubmit="return confirm('این بارگذاری از محاسبه فروش خارج شود؟')">@csrf<input type="text" name="reason" required minlength="5" maxlength="500" placeholder="دلیل ابطال (اجباری)" style="width:220px;padding:6px;font-size:11px"><button class="danger" type="submit">ابطال</button></form>
@endif
@if($import->void_reason)<div class="small">علت ابطال: {{ $import->void_reason }}</div>@endif
</div>
@empty <span class="small">هنوز فایلی بارگذاری نشده است.</span> @endforelse
</div></td></tr>
@endforeach
</tbody></table></div>@endif
<p class="small" style="margin-top:14px">حداکثر ۵ فایل را می‌توانید در هر نوبت انتخاب کنید. هر فایل مستقل اعتبارسنجی می‌شود؛ فایل‌های معتبر ثبت می‌شوند و خطای فایل‌های نامعتبر جداگانه نمایش داده می‌شود. فایل باید مربوط به همین محصول و شرکت پخش باشد و شامل کد ویزیتور (یا کد ابتدای نام ویزیتور) و مقدار فروش باشد. هر فایل جدید به فروش قبلی اضافه می‌شود. فایل یکسان دوباره‌شماری نمی‌شود.</p>
</section>
</main></div></div>
<script>
(function(){
 const companySelect=document.querySelector('[name="distribution_company_id"]');
 const productSelect=document.querySelector('[name="product_id"]');
 if(!companySelect||!productSelect)return;
 const filterProducts=()=>{
  const companyId=companySelect.value;
  Array.from(productSelect.options).forEach((option,index)=>{
   if(index===0)return;
   option.hidden=!companyId||option.dataset.companyId!==companyId;
   option.disabled=option.hidden;
  });
  if(productSelect.selectedOptions[0]?.disabled)productSelect.value='';
 };
 companySelect.addEventListener('change',filterProducts);filterProducts();
})();
</script>@include('partials.jalali-date-picker')
</body></html>
