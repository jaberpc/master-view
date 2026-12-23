<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>مدیریت محصولات</title>
<style>
@font-face{font-family:IranSans;src:url('/fonts/IRANSans-web.woff') format('woff');font-display:swap}
*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#172033;font-family:IranSans,Tahoma,Arial,sans-serif;font-size:14px}
.layout{display:flex;min-height:calc(100vh - 60px)}.sidebar{position:sticky;top:0;align-self:flex-start;width:252px;flex:0 0 252px;height:calc(100vh - 60px);overflow-y:auto;background:#fff;border-left:1px solid #e2e8f0;padding:20px 14px}.main{flex:1;min-width:0}.nav a{display:block;padding:11px 12px;margin:3px 0;border-radius:8px;color:#334155;text-decoration:none;line-height:1.7}.nav a.active,.nav a:hover{background:#eaf0ff;color:#1d4ed8}.nav-label{display:block;font-size:11px;color:#94a3b8;margin:18px 12px 7px;line-height:1.7}.nav .disabled{display:block;padding:11px 12px;margin:3px 0;border-radius:8px;color:#94a3b8;line-height:1.7;cursor:not-allowed}.nav .soon{font-size:10px;color:#94a3b8}
.wrap{max-width:1280px;margin:28px auto;padding:0 18px}.top{background:#15243b;color:#fff;padding:18px 4%;display:flex;justify-content:space-between;align-items:center}.top-account{display:flex;align-items:center;gap:12px}.top-user{font-size:12px;color:#cbd5e1}.top-account form{margin:0}.top-logout{padding:8px 14px}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px;margin-bottom:18px}.head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}.muted,.small{color:#64748b;font-size:12px}.fields{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-top:16px}label{display:block;font-size:12px;color:#475569;margin-bottom:6px}input,select{width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:10px;background:#fff;font:inherit}
button,.btn{border:0;border-radius:8px;padding:10px 16px;background:#1d4ed8;color:#fff;font:inherit;cursor:pointer;text-decoration:none;display:inline-block}.secondary{background:#475569}.danger{background:#b91c1c}.success{background:#ecfdf5;color:#166534;border:1px solid #bbf7d0;padding:12px;border-radius:9px;margin-bottom:16px}.errors{background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:12px;border-radius:9px;margin-bottom:16px}
.tablewrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:850px}th,td{text-align:right;border-bottom:1px solid #e5eaf1;padding:12px 9px;vertical-align:middle}th{font-size:12px;color:#64748b;background:#f8fafc}.pill{border-radius:20px;padding:4px 9px;background:#ecfdf5;color:#166534;font-size:11px}.closed{background:#f1f5f9;color:#475569}.actions{display:flex;gap:6px;align-items:center;flex-wrap:wrap}.actions form{margin:0}.pagination{margin-top:16px}.legacy{border-color:#f5d08a;background:#fffbeb}
@media(max-width:900px){.fields{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:800px){.layout{display:block}.sidebar{position:relative;width:100%;height:auto;max-height:42vh;overflow:auto;border:0;border-bottom:1px solid #e2e8f0}.fields{grid-template-columns:1fr}.top{gap:10px;flex-wrap:wrap}}
</style>
@include('partials.admin-shell-styles')
</head>
<body>
@include('partials.top-header')
<div class="layout">
<aside class="sidebar"><div style="font-weight:bold;padding:8px 12px 20px">مدیریت سامانه</div><nav class="nav">@include('partials.sidebar-links', ['active' => 'products'])</nav></aside>
<div class="main"><main class="wrap">
<div class="head" style="margin-bottom:20px"><div><h1 style="font-size:23px;margin:0 0 6px">مدیریت محصولات</h1><div class="muted">هر محصول به یک شرکت پخش اختصاص دارد؛ کد کالا در همان شرکت یکتا است.</div></div></div>
@if(session('success'))<div class="success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="errors">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

<section class="card"><h2 style="font-size:16px;margin:0">ثبت محصول جدید</h2>
<form method="post" action="{{ route('products.store') }}">@csrf
<div class="fields">
<div><label>شرکت پخش</label><select name="distribution_company_id" required><option value="">انتخاب شرکت پخش</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected(old('distribution_company_id') == $company->id)>{{ $company->name }}</option>@endforeach</select></div>
<div><label>برند</label><select name="brand_id" required><option value="">انتخاب برند</option>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected(old('brand_id') == $brand->id)>{{ $brand->persian_name }} — {{ $brand->english_name }}</option>@endforeach</select></div>
<div><label>کد کالا</label><input name="code" value="{{ old('code') }}" maxlength="80" required></div>
<div><label>نام محصول</label><input name="name" value="{{ old('name') }}" maxlength="255" required></div>
<div><button type="submit">ثبت محصول</button></div>
</div></form></section>

@if($legacyProducts->isNotEmpty())
<section class="card legacy"><h2 style="font-size:16px;margin:0 0 8px">محصولات قدیمی بدون شرکت پخش</h2>
<p class="small">این محصولات از نسخه قبلی باقی مانده‌اند. برای حفظ سوابق، در این مرحله به‌صورت خودکار به شرکتی منتسب نشده‌اند. برای هر محصولی که شرکت آن مشخص است، از مسیر «تعیین شرکت پخش» اقدام کنید. اگر سوابق تارگت آن به چند شرکت مربوط است، ابتدا باید آن سوابق جداگانه بررسی شوند.</p>
<div class="tablewrap"><table style="min-width:650px"><thead><tr><th>کد کالا</th><th>نام محصول</th><th>برند</th><th>وضعیت</th></tr></thead><tbody>
@foreach($legacyProducts as $legacy)
<tr><td>{{ $legacy->code }}</td><td>{{ $legacy->name }}</td><td>{{ $legacy->brand?->persian_name ?? '—' }}</td><td>
<details><summary class="btn secondary" style="padding:7px 10px">تعیین شرکت پخش</summary>
<form method="post" action="{{ route('products.update',$legacy) }}" style="min-width:260px;padding:10px;background:#fff;border:1px solid #e2e8f0;border-radius:8px;margin-top:6px">@csrf @method('PUT')
<label>شرکت پخش</label><select name="distribution_company_id" required><option value="">انتخاب شرکت</option>@foreach($companies as $company)<option value="{{ $company->id }}">{{ $company->name }}</option>@endforeach</select>
<label style="margin-top:8px">برند</label><select name="brand_id" required>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected($legacy->brand_id == $brand->id)>{{ $brand->persian_name }} — {{ $brand->english_name }}</option>@endforeach</select>
<label style="margin-top:8px">کد کالا</label><input name="code" value="{{ $legacy->code }}" required maxlength="80">
<label style="margin-top:8px">نام محصول</label><input name="name" value="{{ $legacy->name }}" required maxlength="255">
<button style="margin-top:10px" type="submit">ذخیره و انتساب</button></form></details>
</td></tr>@endforeach
</tbody></table></div></section>
@endif

<section class="card"><h2 style="font-size:16px;margin:0 0 14px">فهرست محصولات</h2>
<form method="get" action="{{ route('products.index') }}" class="fields" style="margin-top:0">
<div><label>جستجو</label><input name="q" value="{{ request('q') }}" placeholder="کد، نام، برند یا شرکت پخش"></div>
<div><label>شرکت پخش</label><select name="distribution_company_id"><option value="">همه شرکت‌های مجاز</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected(request('distribution_company_id') == $company->id)>{{ $company->name }}</option>@endforeach</select></div>
<div><label>وضعیت</label><select name="status"><option value="">همه</option><option value="active" @selected(request('status') === 'active')>فعال</option><option value="inactive" @selected(request('status') === 'inactive')>غیرفعال</option></select></div>
<div><label>تعداد در صفحه</label><select name="per_page">@foreach([25,50,100,200] as $size)<option value="{{ $size }}" @selected((int)request('per_page',25) === $size)>{{ $size }}</option>@endforeach</select></div>
<div><button type="submit">اعمال فیلتر</button> <a class="btn secondary" href="{{ route('products.index') }}">پاک‌کردن</a></div>
</form>
<div class="tablewrap" style="margin-top:16px"><table><thead><tr>
<th><a href="{{ route('products.index', array_merge(request()->query(), ['sort'=>'code','direction'=>request('direction')==='asc'?'desc':'asc'])) }}">کد کالا</a></th>
<th><a href="{{ route('products.index', array_merge(request()->query(), ['sort'=>'name','direction'=>request('direction')==='asc'?'desc':'asc'])) }}">نام محصول</a></th>
<th>برند</th><th>شرکت پخش</th><th>وضعیت</th><th>عملیات</th>
</tr></thead><tbody>
@forelse($products as $product)
<tr><td>{{ $product->code }}</td><td>{{ $product->name }}</td><td>{{ $product->brand?->persian_name ?? '—' }}</td><td>{{ $product->distributionCompany?->name ?? '—' }}</td>
<td><span class="pill {{ $product->is_active ? '' : 'closed' }}">{{ $product->is_active ? 'فعال' : 'غیرفعال' }}</span></td>
<td><div class="actions">
<details><summary class="btn secondary" style="padding:7px 10px">ویرایش</summary>
<form method="post" action="{{ route('products.update',$product) }}" style="min-width:260px;padding:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;margin-top:6px">@csrf @method('PUT')
<label>شرکت پخش</label><select name="distribution_company_id" required>@foreach($companies as $company)<option value="{{ $company->id }}" @selected($product->distribution_company_id == $company->id)>{{ $company->name }}</option>@endforeach</select>
<label style="margin-top:8px">برند</label><select name="brand_id" required>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected($product->brand_id == $brand->id)>{{ $brand->persian_name }} — {{ $brand->english_name }}</option>@endforeach</select>
<label style="margin-top:8px">کد کالا</label><input name="code" value="{{ $product->code }}" required maxlength="80">
<label style="margin-top:8px">نام محصول</label><input name="name" value="{{ $product->name }}" required maxlength="255">
<button style="margin-top:10px" type="submit">ذخیره تغییرات</button></form></details>
<form method="post" action="{{ route('products.toggle-status',$product) }}">@csrf<button class="{{ $product->is_active ? 'danger' : '' }}" type="submit">{{ $product->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}</button></form>
</div></td></tr>
@empty<tr><td colspan="6" class="muted">محصولی با این شرایط یافت نشد.</td></tr>@endforelse
</tbody></table></div>
<div class="pagination">{{ $products->links() }}</div>
</section>
</main></div></div>
@include('partials.jalali-date-picker')
</body></html>
