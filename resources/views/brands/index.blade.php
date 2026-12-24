<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>مدیریت برندها</title>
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


*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#172033;font-family:'IranSans',Tahoma,Arial,sans-serif;font-size:14px}.top{background:#15243b;color:white;padding:18px 4%;display:flex;justify-content:space-between;align-items:center}.top strong{font-size:18px}.layout{display:flex;min-height:calc(100vh - 60px)}.sidebar{width:252px;flex:0 0 252px;background:#fff;border-left:1px solid #e2e8f0;padding:20px 14px}.brand-title{font-weight:bold;font-size:15px;padding:8px 12px 20px}.nav-label{font-size:11px;color:#94a3b8;margin:18px 12px 7px;font-weight:bold}.nav a{display:flex;padding:11px 12px;margin:3px 0;border-radius:8px;color:#334155;text-decoration:none}.nav a:hover,.nav a.active{background:#eaf0ff;color:#1d4ed8}.main{flex:1;min-width:0}.wrap{max-width:1180px;margin:28px auto;padding:0 18px}.head{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}.muted,.small{color:#64748b;font-size:12px}.card{background:white;border:1px solid #e2e8f0;border-radius:14px;padding:20px;margin-bottom:18px}.card h2{font-size:16px;margin:0 0 16px}.fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}label{display:block;font-size:12px;color:#475569;margin-bottom:6px}input,textarea{width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:10px;background:white;font:inherit}textarea{min-height:75px;resize:vertical}button,.btn{border:0;border-radius:8px;padding:10px 16px;background:#1d4ed8;color:white;font:inherit;cursor:pointer;text-decoration:none;display:inline-block}.secondary{background:#475569}.danger{background:#b91c1c}.success{background:#ecfdf5;color:#166534;border:1px solid #bbf7d0;padding:12px;border-radius:9px;margin-bottom:16px}.errors{background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:12px;border-radius:9px;margin-bottom:16px}.tablewrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:920px}th,td{text-align:right;border-bottom:1px solid #e5eaf1;padding:12px 9px;vertical-align:middle}th{font-size:12px;color:#64748b;background:#f8fafc}.pill{border-radius:20px;padding:4px 9px;background:#ecfdf5;color:#166534;font-size:11px}.off{background:#f1f5f9;color:#475569}.logo{width:58px;height:58px;object-fit:contain;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:5px}.edit{min-width:300px}.edit input,.edit textarea{margin-bottom:6px;padding:7px;font-size:12px}.inline{display:inline}.full{grid-column:1/-1}.help{font-size:11px;color:#64748b;margin-top:5px}@media(max-width:850px){.layout{display:block}.sidebar{width:100%;padding:8px 12px;border-left:0;border-bottom:1px solid #e2e8f0}.brand-title{display:none}.nav{display:flex;flex-wrap:wrap}.nav-label{width:100%;margin:8px}.nav a{padding:8px 10px;font-size:12px}}@media(max-width:760px){.fields{grid-template-columns:1fr}.head{align-items:flex-start;gap:12px;flex-direction:column}.top{padding:14px 18px}}
.sidebar{position:sticky;top:0;align-self:flex-start;height:calc(100vh - 60px);overflow-y:auto;flex:0 0 252px;width:252px}.sidebar .nav a,.sidebar .nav .disabled{display:flex;align-items:center;gap:6px;padding:11px 12px;margin:3px 0;border-radius:8px;text-decoration:none}.sidebar .nav a{color:#334155}.sidebar .nav a:hover,.sidebar .nav a.active{background:#eaf0ff;color:#1d4ed8}.sidebar .nav-label{font-size:11px;color:#94a3b8;margin:18px 12px 7px;font-weight:bold}@media(max-width:800px){.layout{display:block}.sidebar{position:relative;width:100%;height:auto;max-height:42vh;overflow-y:auto;flex:auto;border-left:0;border-bottom:1px solid #e2e8f0}}\n.top-account{display:flex;align-items:center;gap:12px}.top-user{font-size:12px;color:#cbd5e1}.top-account form{display:inline;margin:0}.top-logout{padding:8px 14px;min-width:64px}@media(max-width:520px){.top{gap:10px;padding:14px 4%;flex-wrap:wrap}.top-account{gap:8px}.top-user{max-width:145px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}}\n</style>
@include('partials.admin-shell-styles')</head>
<body>
@include('partials.top-header')
<div class="layout"><aside class="sidebar"><div class="brand">مدیریت سامانه</div><nav class="nav">@include('partials.sidebar-links', ['active' => 'brands'])</nav></aside><div class="main"><main class="wrap">
<div class="head"><div><h1 style="font-size:23px;margin:0 0 6px">مدیریت برندها</h1><div class="muted">ثبت برند دوزبانه، مدیریت لوگو و کنترل وضعیت</div></div><a class="btn secondary" href="{{ route('product-targets.index') }}">بازگشت به داشبورد</a></div>
@if(session('success'))<div class="success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="errors">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<section class="card"><h2>ثبت برند جدید</h2><form method="post" enctype="multipart/form-data" action="{{ route('brands.store') }}">@csrf
<div class="fields">
<div><label>نام فارسی برند</label><input name="persian_name" value="{{ old('persian_name') }}" maxlength="150" required></div>
<div><label>نام انگلیسی برند</label><input name="english_name" value="{{ old('english_name') }}" maxlength="150" required dir="ltr"></div>
<div><label>کد برند</label><input name="code" value="{{ old('code') }}" maxlength="50" required dir="ltr" placeholder="Dr. Bone"><div class="help">فاصله در کد برند مجاز است؛ کد را مطابق نام درج‌شده در فایل اکسل وارد کنید.</div></div>
<div><label>لوگوی برند (PNG/JPG/WebP، حداکثر ۲ مگابایت)</label><input type="file" name="logo" accept=".png,.jpg,.jpeg,.webp" required></div>
<div><label>وب‌سایت رسمی (اختیاری)</label><input type="url" name="website_url" value="{{ old('website_url') }}" dir="ltr" placeholder="https://example.com"></div>
<div><label>ترتیب نمایش</label><input type="number" name="sort_order" min="0" max="65535" value="{{ old('sort_order', 0) }}"></div>
<div class="full"><label>توضیحات (اختیاری)</label><textarea name="description" maxlength="2000">{{ old('description') }}</textarea></div>
<div class="full"><button type="submit">ثبت برند</button></div></div></form></section>
<section class="card"><h2>فهرست برندها</h2>
@if($brands->isEmpty())<p class="muted">هنوز برندی ثبت نشده است.</p>@else
<div class="tablewrap"><table><thead><tr><th>لوگو</th><th>نام فارسی</th><th>نام انگلیسی</th><th>کد</th><th>محصولات</th><th>وضعیت</th><th>ویرایش</th><th>عملیات</th></tr></thead><tbody>
@foreach($brands as $brand)<tr>
<td>@if($brand->logo_path)<img class="logo" src="{{ asset($brand->logo_path) }}" alt="لوگوی {{ $brand->persian_name }}">@else<span class="small">بدون لوگو</span>@endif</td>
<td><strong>{{ $brand->persian_name }}</strong></td><td dir="ltr">{{ $brand->english_name }}</td><td dir="ltr">{{ $brand->code }}</td><td>{{ $brand->products_count }}</td><td><span class="pill {{ $brand->is_active ? '' : 'off' }}">{{ $brand->is_active ? 'فعال' : 'غیرفعال' }}</span></td>
<td><form class="edit" method="post" enctype="multipart/form-data" action="{{ route('brands.update',$brand) }}">@csrf @method('put')
<input name="persian_name" value="{{ $brand->persian_name }}" maxlength="150" required aria-label="نام فارسی">
<input name="english_name" value="{{ $brand->english_name }}" maxlength="150" required dir="ltr" aria-label="نام انگلیسی">
<input name="code" value="{{ $brand->code }}" maxlength="50" required dir="ltr" aria-label="کد برند"><div class="help">فاصله در کد برند مجاز است.</div>
<input type="file" name="logo" accept=".png,.jpg,.jpeg,.webp" aria-label="لوگوی جدید">
<input type="url" name="website_url" value="{{ $brand->website_url }}" dir="ltr" placeholder="وب‌سایت">
<input type="number" name="sort_order" min="0" max="65535" value="{{ $brand->sort_order }}">
<textarea name="description" maxlength="2000" placeholder="توضیحات">{{ $brand->description }}</textarea>
<button type="submit">ذخیره ویرایش</button></form></td>
<td><form class="inline" method="post" action="{{ route('brands.toggle-status',$brand) }}" onsubmit="return confirm('وضعیت این برند تغییر کند؟')">@csrf<button class="{{ $brand->is_active ? 'danger' : 'secondary' }}" type="submit">{{ $brand->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}</button></form></td>
</tr>@endforeach
</tbody></table></div>@endif
<p class="small" style="margin-top:14px">حذف فیزیکی برند در این صفحه وجود ندارد. غیرفعال‌سازی، انتخاب برند برای محصولات جدید را متوقف می‌کند و سوابق محصولات قبلی را حفظ می‌کند.</p>
</section></main></div></div>@include('partials.jalali-date-picker')
</body></html>