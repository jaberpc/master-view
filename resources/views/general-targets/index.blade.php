<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>تارگت</title>
<style>
@font-face{font-family:'IranSans';src:url('/fonts/IRANSans-web.woff') format('woff');font-style:normal;font-weight:400;font-display:swap}
@font-face{font-family:'IranSans';src:url('/fonts/IranianSansBold.ttf') format('truetype');font-style:normal;font-weight:700;font-display:swap}
*{box-sizing:border-box}
body{margin:0;background:#f4f6fa;color:#172033;font-family:'IranSans',Tahoma,Arial,sans-serif;font-size:14px}
.top{background:#15243b;color:#fff;padding:18px 4%;display:flex;justify-content:space-between;align-items:center}
.top-account{display:flex;align-items:center;gap:12px}.top-user{font-size:12px;color:#cbd5e1}.top-account form{display:inline;margin:0}.top-logout{padding:8px 14px;min-width:64px}
.layout{display:flex;min-height:calc(100vh - 60px)}
.sidebar{position:sticky;top:0;align-self:flex-start;width:252px;flex:0 0 252px;height:calc(100vh - 60px);overflow-y:auto;background:#fff;border-left:1px solid #e2e8f0;padding:20px 14px}
.sidebar .brand{font-weight:700;padding:8px 12px 20px}
.sidebar .nav a,.sidebar .nav .disabled{display:flex;align-items:center;gap:6px;padding:11px 12px;margin:3px 0;border-radius:8px;text-decoration:none;line-height:1.7}
.sidebar .nav a{color:#334155}.sidebar .nav a:hover,.sidebar .nav a.active{background:#eaf0ff;color:#1d4ed8}
.sidebar .nav-label{display:block;font-size:11px;color:#94a3b8;margin:18px 12px 7px;font-weight:700}
.sidebar .nav .disabled{color:#94a3b8;cursor:not-allowed}.sidebar .nav .soon{font-size:10px;color:#94a3b8}
.main{flex:1;min-width:0}.wrap{max-width:1180px;margin:28px auto;padding:0 18px}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px;margin-bottom:18px}
.fields{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
label{display:block;font-size:12px;color:#475569;margin-bottom:6px}
input,select{width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:10px;background:#fff;font:inherit;color:#172033}


.success{background:#ecfdf5;color:#166534;padding:12px;border-radius:9px;margin-bottom:16px}
.errors{background:#fef2f2;color:#991b1b;padding:12px;border-radius:9px;margin-bottom:16px}
.muted,.small{color:#64748b;font-size:12px}.target{border:1px solid #e2e8f0;border-radius:10px;padding:16px;margin-top:12px}
.row{display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap}
.pill{border-radius:20px;padding:5px 10px;background:#fef3c7;color:#92400e;font-size:11px}
.pill.active{background:#dcfce7;color:#166534}.pill.inactive{background:#e2e8f0;color:#475569}
.filters{display:grid;grid-template-columns:minmax(220px,2fr) minmax(150px,1fr) minmax(150px,1fr) auto;gap:10px;align-items:end}
.filter-actions{display:flex;align-items:center;gap:8px;white-space:nowrap}
.target-actions{display:flex;justify-content:flex-start;align-items:center;gap:8px;flex-wrap:wrap;margin-top:14px}
.target-actions form{margin:0}.target-actions button{min-width:120px}

.jalali-date{text-align:right;direction:ltr}
@media(max-width:850px){.layout{display:block}.sidebar{position:relative;width:100%;height:auto;max-height:42vh;overflow-y:auto;flex:auto;border-left:0;border-bottom:1px solid #e2e8f0}.fields,.filters{grid-template-columns:1fr}.wrap{margin:18px auto}}
@media(max-width:520px){.top{gap:10px;padding:14px 4%;flex-wrap:wrap}.top-account{gap:8px}.top-user{max-width:145px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}}
</style>
@include('partials.admin-shell-styles')</head>
<body>
@include('partials.top-header')
<div class="layout"><aside class="sidebar"><div class="brand">مدیریت سامانه</div><nav class="nav">@include('partials.sidebar-links', ['active' => 'general-targets'])</nav></aside>
<div class="main"><main class="wrap">
<div class="row" style="margin-bottom:18px"><div><h1 style="font-size:23px;margin:0 0 6px">تارگت</h1><div class="muted">تعریف و مدیریت تارگت‌های عمومی و تک‌محصولی و عملیات فروش</div></div></div>
@if(session('success'))<div class="success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="errors">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<section class="card"><h2 style="margin-top:0;font-size:17px">تعریف تارگت جدید</h2>
<form method="post" action="{{ route('general-targets.store') }}">@csrf
<div class="fields">
<div><label>نام تارگت</label><input name="title" maxlength="180" required placeholder="مثلاً تارگت فروش زمستان"></div>
<div><label>شرکت پخش</label><select name="distribution_company_id" required><option value="">انتخاب شرکت پخش</option>@foreach($companies as $company)<option value="{{ $company->id }}">{{ $company->name }}</option>@endforeach</select></div>
<div><label>نوع تارگت</label><select name="target_type" id="target-type" required><option value="carton" @selected(old("target_type", "carton") === "carton")>کارتن</option><option value="coverage" @selected(old("target_type") === "coverage")>پوشش مشتری</option></select></div>
<div id="brand-field"><label for="brand-id">برند</label><select name="brand_id" id="brand-id"><option value="">انتخاب برند</option>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected(old("brand_id") == $brand->id)>{{ $brand->name }}</option>@endforeach</select></div>
<div><label>تاریخ شروع (شمسی)</label><input type="text" data-jalali-picker data-gregorian-target="start_date" inputmode="numeric" placeholder="انتخاب تاریخ شمسی" required value="{{ old('start_date') ? old('start_date') : '' }}"></div>
<div><label>تاریخ پایان (شمسی)</label><input type="text" data-jalali-picker data-gregorian-target="end_date" inputmode="numeric" placeholder="انتخاب تاریخ شمسی" required value="{{ old('end_date') ? old('end_date') : '' }}"></div>
<input type="hidden" name="start_date" data-gregorian-value>
<input type="hidden" name="end_date" data-gregorian-value>
<div><label>پاداش هر ویزیتور (تومان)</label><input type="number" name="reward_amount" min="0" step="1000" required value="{{ old('reward_amount', 0) }}" placeholder="مثلاً 5000000"></div>
<div style="align-self:end"><button class="btn btn-primary" type="submit">ایجاد تارگت و آماده‌سازی فایل</button></div>
</div>
</form><p class="small">پس از ایجاد، فایل اکسل ویزیتورهای فعال شرکت پخش تولید می‌شود. تا بارگذاری فایل تکمیل‌شده، هیچ تارگتی برای کاربران فعال نخواهد شد.</p></section>
<section class="card" id="product-target-create">
<h2 style="margin-top:0;font-size:17px">تعریف تارگت تک‌محصولی</h2>
<p class="muted">برای تعیین هدف کارتن مستقل هر ویزیتور برای یک محصول مشخص. برند به‌صورت خودکار از روی محصول تعیین می‌شود.</p>
<form method="post" action="{{ route('product-targets.store') }}">@csrf
<div class="fields">
<div><label>شرکت پخش</label><select name="distribution_company_id" id="product-target-company" required><option value="">انتخاب شرکت پخش</option>@foreach($companies as $company)<option value="{{ $company->id }}">{{ $company->name }}</option>@endforeach</select></div>
<div><label>محصول</label><select name="product_id" id="product-target-product" required><option value="">ابتدا شرکت پخش را انتخاب کنید</option>@foreach($products as $product)<option value="{{ $product->id }}" data-company-id="{{ $product->distribution_company_id }}">{{ $product->name }} — {{ $product->brand?->persian_name ?? $product->brand?->name }}</option>@endforeach</select></div>
<div><label>عنوان تارگت</label><input name="title" maxlength="180" required placeholder="مثلاً تارگت فروش محصول زمستان"></div>
<div><label>تاریخ شروع (شمسی)</label><input id="product-target-start-jalali" type="text" inputmode="numeric" autocomplete="off" placeholder="انتخاب تاریخ شمسی" data-jalali-picker required><input type="hidden" name="start_date" data-gregorian-value></div>
<div><label>تاریخ پایان (شمسی)</label><input id="product-target-end-jalali" type="text" inputmode="numeric" autocomplete="off" placeholder="انتخاب تاریخ شمسی" data-jalali-picker required><input type="hidden" name="end_date" data-gregorian-value></div>
<div><label>پاداش هر ویزیتور (تومان)</label><input type="number" step="1" min="0" name="reward_amount" value="0" required></div>
<div style="align-self:end"><button class="btn btn-primary" type="submit">ایجاد تارگت تک‌محصولی</button></div>
</div></form>
<p class="small">پس از ایجاد، در بخش «بارگذاری و سوابق فروش» فایل تخصیص اهداف را دریافت و تکمیل کنید. تا ثبت فایل تخصیص، تارگت برای ویزیتورها فعال نمی‌شود.</p>
</section>
<section class="card"><h2 style="margin-top:0;font-size:17px">جستجو و فیلتر تارگت‌ها</h2>
<form method="get" class="filters">@if(request()->boolean('trash'))<input type="hidden" name="trash" value="1">@endif<div><label>جستجو</label><input name="q" value="{{ request('q') }}" placeholder="نام تارگت یا شرکت پخش"></div>
<div><label>شرکت پخش</label><select name="distribution_company_id"><option value="">همه شرکت‌ها</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected(request('distribution_company_id') == $company->id)>{{ $company->name }}</option>@endforeach</select></div>
<div><label>وضعیت</label><select name="status"><option value="">همه وضعیت‌ها</option><option value="awaiting_file" @selected(request('status')==='awaiting_file')>منتظر فایل نهایی</option><option value="active" @selected(request('status')==='active')>فعال</option><option value="inactive" @selected(request('status')==='inactive')>غیرفعال</option></select></div>
<div class="filter-actions"><button class="btn btn-primary-soft" type="submit">جستجو</button>@if(auth()->user()->isSystemAdmin())<a class="btn {{ request()->boolean('trash') ? 'btn-secondary' : 'btn-danger-soft' }}" href="{{ route('general-targets.index', request()->boolean('trash') ? [] : ['trash' => 1]) }}">{{ request()->boolean('trash') ? 'بازگشت به تارگت‌ها' : 'زباله‌دان' }}</a>@endif</div></form>
@forelse($targets as $target)
<div class="target">
<div class="row"><div><strong>{{ $target->title }}</strong><div class="small">{{ $target->distributionCompany->name }} · نوع: {{ $target->target_type === "coverage" ? "پوشش مشتری" : ($target->target_type === "carton" ? "کارتن" : $target->target_type) }}@if($target->brand) · برند: {{ $target->brand->name }}@endif · شروع: <time data-jalali-date datetime="{{ $target->start_date?->format('Y-m-d') }}">{{ $target->start_date?->format('Y/m/d') }}</time> · پایان: <time data-jalali-date datetime="{{ $target->end_date?->format('Y-m-d') }}">{{ $target->end_date?->format('Y/m/d') }}</time> · پاداش هر نفر: {{ number_format((float)$target->reward_amount, 0) }} تومان</div></div>
<span class="pill {{ $target->status==='active' && $target->end_date && $target->end_date->lt(now()->startOfDay()) ? 'inactive' : ($target->status==='active'?'active':($target->status==='inactive'?'inactive':'')) }}">{{ $target->status==='awaiting_file'?'منتظر فایل نهایی':($target->status==='active' && $target->end_date && $target->end_date->lt(now()->startOfDay())?'پایان‌یافته':($target->status==='active'?'فعال':($target->status==='inactive'?'غیرفعال':'پیش‌نویس'))) }}</span></div>
@if($target->trashed())
<div class="target-actions">
<form method="post" action="{{ route('general-targets.restore',$target->id) }}">@csrf<button class="btn btn-sm btn-primary" type="submit">بازیابی تارگت</button></form>
<form method="post" action="{{ route('general-targets.force-destroy',$target->id) }}" onsubmit="return confirm('حذف دائمی و غیرقابل‌بازگشت این تارگت و تمام تخصیص‌ها و سوابق واردسازی آن انجام شود؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" type="submit">حذف کامل و دائمی</button></form>
</div>
@elseif($target->status==='awaiting_file')
<div class="row" style="margin-top:14px"><div class="small">تعداد ویزیتورهای فعال فعلی شرکت: {{ \App\Models\Visitor::where('distribution_company_id',$target->distribution_company_id)->where('is_active',true)->whereNull('deleted_at')->count() }}</div><a class="btn btn-primary" href="{{ route('general-targets.template',$target) }}">دانلود فایل اکسل ویزیتورها</a></div>
<form method="post" enctype="multipart/form-data" action="{{ route('general-targets.final-file',$target) }}" style="margin-top:14px">@csrf<label>بارگذاری فایل اکسل نهایی تکمیل‌شده</label><div class="row"><input style="max-width:420px" type="file" name="file" accept=".xlsx,.csv" required><button class="btn btn-primary" type="submit">بررسی و فعال‌سازی تارگت</button></div><div class="small">فقط ویزیتورهای فعال همین شرکت و شناسه‌های موجود در فایل پذیرفته می‌شوند. مقدار هدف باید بیشتر از صفر باشد.</div></form>
@else
<div class="small" style="margin-top:12px">تخصیص‌یافته به {{ $target->allocations->count() }} ویزیتور · مجموع هدف: {{ rtrim(rtrim(number_format((float)$target->allocations->sum('target_cartons'), 3, '.', ','), '0'), '.') }} {{ $target->target_type === 'coverage' ? 'مشتری' : 'کارتن' }} · فایل نهایی: {{ $target->imports->last()?->original_filename ?? '—' }}</div>
@endif
@if(!$target->trashed())
<div class="target-actions">
@if(in_array($target->status, ['active','inactive'], true))
<form method="post" action="{{ route('general-targets.toggle-status',$target) }}" onsubmit="return confirm('وضعیت تارگت تغییر کند؟')">@csrf<button class="btn btn-sm {{ $target->status==='active'?'btn-danger-soft':'btn-success-soft' }}" type="submit">{{ $target->status==='active'?'غیرفعال‌سازی':'فعال‌سازی' }}</button></form>
@endif
<form method="post" action="{{ route('general-targets.destroy',$target) }}" onsubmit="return confirm('تارگت به زباله‌دان منتقل شود؟ اطلاعات و تخصیص‌ها حفظ می‌شوند.')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger-soft" type="submit">انتقال به زباله‌دان</button></form>
</div>
@endif
</div>
@empty<div class="muted" style="padding:18px 0">تارگتی مطابق فیلترها پیدا نشد.</div>@endforelse
<div style="margin-top:16px">{{ $targets->links() }}</div>
<hr style="border:0;border-top:1px solid #e2e8f0;margin:24px 0">
<h2 style="font-size:17px">تارگت‌های تک‌محصولی</h2>
<p class="small">تارگت‌های تک‌محصولی نیز در همین فهرست نمایش داده می‌شوند؛ برای دریافت فایل تخصیص، از دکمه مربوط به هر تارگت استفاده کنید.</p>
@forelse($productTargets as $productTarget)
<div class="target">
 <div class="row" style="align-items:flex-start;gap:12px;flex-wrap:wrap">
  <div style="flex:1;min-width:260px"><strong>{{ $productTarget->title }}</strong>
   <div class="small">{{ $productTarget->product?->name }} · برند: {{ $productTarget->product?->brand?->persian_name ?? $productTarget->product?->brand?->name ?? '—' }} · {{ $productTarget->distributionCompany->name }}</div>
   <div class="small">شروع: <time data-jalali-date datetime="{{ $productTarget->start_date?->format('Y-m-d') }}">{{ $productTarget->start_date?->format('Y/m/d') }}</time> · پایان: <time data-jalali-date datetime="{{ $productTarget->end_date?->format('Y-m-d') }}">{{ $productTarget->end_date?->format('Y/m/d') }}</time> · پاداش هر ویزیتور: {{ number_format((float)$productTarget->reward_amount,0) }} تومان</div>
  </div>
  <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end">
   <span class="pill {{ $productTarget->allocations->isEmpty() ? '' : ($productTarget->is_active ? 'active' : 'inactive') }}">{{ $productTarget->allocations->isEmpty() ? 'منتظر فایل تخصیص' : ($productTarget->is_active ? 'فعال' : 'غیرفعال') }}</span>
   @if($productTarget->allocations->isNotEmpty())
    <form method="post" action="{{ route('product-targets.toggle-status',$productTarget) }}" onsubmit="return confirm('وضعیت این تارگت تک‌محصولی تغییر کند؟')">@csrf<button class="btn btn-sm {{ $productTarget->is_active ? 'btn-danger-soft' : 'btn-success-soft' }}" type="submit">{{ $productTarget->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}</button></form>
   @endif
   <form method="post" action="{{ route('product-targets.destroy',$productTarget) }}" onsubmit="return confirm('هشدار: این تارگت به‌صورت دائمی حذف می‌شود و تمام تخصیص ویزیتورها، فایل‌های بارگذاری‌شده، سوابق و ردیف‌های فروش آن نیز حذف خواهند شد. این عملیات قابل بازگشت نیست. این حذف قابل بازگشت نیست. ادامه می‌دهید؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" type="submit">حذف دائمی تارگت</button></form>
  </div>
 </div>
 <div class="small" style="margin-top:8px">تخصیص‌یافته به {{ $productTarget->allocations->count() }} ویزیتور</div>
 <details class="product-target-sales" style="margin-top:14px;border:1px solid #dbe3ee;border-radius:10px;padding:12px;background:#f8fafc">
  <summary style="cursor:pointer;font-weight:700;color:#1d4ed8;padding:4px">مشاهده بارگذاری و سوابق فروش همین تارگت</summary>
  <div style="margin-top:14px">
   @if($productTarget->allocations->isEmpty())
    <p class="small">ابتدا فایل تخصیص ویزیتورها را دریافت و تکمیل کنید؛ سپس آن را همین‌جا بارگذاری کنید تا تارگت فعال شود.</p>
    <div class="target-actions">
     <a class="btn btn-primary" href="{{ route('product-targets.allocation-template',$productTarget) }}">دانلود فایل اکسل تخصیص ویزیتورها</a>
     <form method="post" enctype="multipart/form-data" action="{{ route('product-targets.allocation-file',$productTarget) }}">
      @csrf
      <input type="file" name="file" accept=".xlsx,.csv" required style="max-width:320px">
      <button class="btn btn-primary" type="submit">ثبت فایل تخصیص و فعال‌سازی</button>
     </form>
    </div>
   @elseif(!$productTarget->is_active)
    <p class="small">این تارگت غیرفعال است. برای فعال‌سازی، از دکمه «فعال‌سازی» در بالای کارت استفاده کنید.</p>
   @else
    @php($productTargetOpen = now()->toDateString() >= $productTarget->start_date->toDateString() && now()->toDateString() <= $productTarget->end_date->toDateString())
    <div class="row"><div class="small">مجموع هدف: {{ number_format((float)$productTarget->target_quantity,3) }} کارتن · فروش ثبت‌شده: {{ number_format((float)$productTarget->cumulative_sales,3) }} کارتن</div><a class="btn btn-secondary" href="{{ route('product-targets.import-sample') }}">دانلود فایل نمونه فروش (CSV)</a></div>
    @if($productTargetOpen)
     <form method="post" enctype="multipart/form-data" action="{{ route('product-targets.import',$productTarget) }}" style="margin-top:12px">
      @csrf
      <label>بارگذاری فایل فروش (XLSX یا CSV؛ هر بار فقط یک فایل؛ فایل جدید جایگزین قبلی می‌شود)</label>
      <input type="file" name="files[]" accept=".xlsx,.csv" required style="max-width:440px">
      <button class="btn btn-primary" style="margin-top:8px" type="submit">بارگذاری و بروزرسانی فروش</button>
     </form>
    @else
     <p class="small" style="margin-top:10px">این تارگت در حال حاضر خارج از بازه زمانی مجاز بارگذاری فروش است.</p>
    @endif
    <h3 style="font-size:14px;margin:18px 0 8px">سوابق بارگذاری این تارگت</h3>
    <div class="history">
     @forelse($productTarget->import_history as $salesImport)
      <div style="padding:8px 0;border-bottom:1px solid #e2e8f0">
       • {{ $salesImport->original_filename }} — <time data-jalali-datetime datetime="{{ $salesImport->imported_at?->format('Y-m-d\\TH:i:s') }}">{{ $salesImport->imported_at?->format('Y/m/d H:i') }}</time> — {{ number_format((float)$salesImport->sales->sum('quantity'),3) }} کارتن — وضعیت: {{ $salesImport->status }}
       @if($salesImport->status === 'completed' && (auth()->user()->isSystemAdmin() || auth()->user()->isCompanyAdmin()))
        <form method="post" action="{{ route('product-target-imports.void',$salesImport) }}" onsubmit="return confirm('این بارگذاری از محاسبه فروش خارج شود؟')">
         @csrf
         <input class="input-inline" type="text" name="reason" required minlength="5" maxlength="500" placeholder="دلیل ابطال (اجباری)">
         <button class="btn btn-sm btn-danger-soft" type="submit">ابطال</button>
        </form>
       @endif
       @if($salesImport->void_reason)<div class="small">علت ابطال: {{ $salesImport->void_reason }}</div>@endif
      </div>
     @empty
      <span class="small">هنوز فایلی برای این تارگت بارگذاری نشده است.</span>
     @endforelse
    </div>
   @endif
  </div>
 </details>
</div>
@empty
<div class="muted" style="padding:12px 0">هنوز تارگت تک‌محصولی ثبت نشده است.</div>
@endforelse
</section></main></div></div>

@include('partials.jalali-date-picker')
<script>
(function () {
    const type = document.getElementById('target-type');
    const field = document.getElementById('brand-field');
    const brand = document.getElementById('brand-id');
    if (!type || !field || !brand) return;
    function syncBrandField() {
        const needsBrand = true;
        field.hidden = !needsBrand;
        brand.disabled = !needsBrand;
        brand.required = needsBrand;
        if (!needsBrand) brand.value = '';
    }
    type.addEventListener('change', syncBrandField);
    syncBrandField();
})();
</script>
<script>
(function(){
 const company=document.getElementById('product-target-company');
 const product=document.getElementById('product-target-product');
 if(!company||!product)return;
 function filterProducts(){
  const id=company.value;
  Array.from(product.options).forEach((option,index)=>{
   if(index===0)return;
   const hidden=!id||option.dataset.companyId!==id;
   option.hidden=hidden; option.disabled=hidden;
  });
  if(product.selectedOptions[0]?.disabled) product.value='';
 }
 company.addEventListener('change',filterProducts); filterProducts();
})();
</script>
</body></html>