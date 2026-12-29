<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>داشبورد مدیریتی</title>
<style>
@font-face{font-family:'IranSans';src:url('/fonts/IRANSans-web.woff') format('woff');font-weight:400;font-display:swap}
@font-face{font-family:'IranSans';src:url('/fonts/IranianSansBold.ttf') format('truetype');font-weight:700;font-display:swap}
*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#172033;font-family:'IranSans',Tahoma,Arial,sans-serif;font-size:14px}
.top{background:#15243b;color:#fff;padding:18px 4%;display:flex;justify-content:space-between;align-items:center}
.layout{display:flex;min-height:calc(100vh - 60px)}.sidebar{position:sticky;top:0;align-self:flex-start;width:252px;flex:0 0 252px;height:calc(100vh - 60px);overflow-y:auto;background:#fff;border-left:1px solid #e2e8f0;padding:20px 14px}
.sidebar .brand{font-weight:700;padding:8px 12px 20px}.sidebar .nav a,.sidebar .nav .disabled{display:flex;align-items:center;gap:6px;padding:11px 12px;margin:3px 0;border-radius:8px;text-decoration:none;line-height:1.7}.sidebar .nav a{color:#334155}.sidebar .nav a:hover,.sidebar .nav a.active{background:#eaf0ff;color:#1d4ed8}.sidebar .nav-label{display:block;font-size:11px;color:#94a3b8;margin:18px 12px 7px;font-weight:700}.sidebar .nav .disabled{color:#94a3b8;cursor:not-allowed}.sidebar .nav .soon{font-size:10px;color:#94a3b8}
.main{flex:1;min-width:0}.wrap{max-width:1250px;margin:28px auto;padding:0 20px}.muted{color:#64748b;font-size:12px}
.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:22px 0}.stat{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px}.stat .label{font-size:12px;color:#64748b}.stat strong{display:block;font-size:27px;margin-top:8px;color:#172033}.stat small{font-size:11px;color:#64748b}
.panels{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.panel{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px}.panel h2{font-size:16px;margin:0 0 14px}.item{padding:10px 0;border-top:1px solid #eef2f7}.item:first-of-type{border-top:0}.item b{display:block}.item span{font-size:11px;color:#64748b}.quick{display:flex;gap:8px;flex-wrap:wrap;margin:18px 0}
@media(max-width:950px){.stats{grid-template-columns:repeat(2,minmax(0,1fr))}.layout{display:block}.sidebar{position:relative;width:100%;height:auto;max-height:42vh;overflow-y:auto;flex:auto;border-left:0;border-bottom:1px solid #e2e8f0}.panels{grid-template-columns:1fr}}
@media(max-width:520px){.stats{gap:8px}.stat{padding:12px}.stat strong{font-size:22px}.wrap{padding:0 12px}}
</style>
@include('partials.admin-shell-styles')</head>
<body>
@include('partials.top-header')
<div class="layout"><aside class="sidebar"><div class="brand">مدیریت سامانه</div><nav class="nav">@include('partials.sidebar-links', ['active' => 'dashboard'])</nav></aside>
<div class="main"><main class="wrap">
<h1 style="font-size:23px;margin:0 0 6px">داشبورد مدیریتی</h1><div class="muted">نمای کلی وضعیت تارگت‌ها، اطلاعات پایه و فعالیت فروش</div>
<div class="stats">
<div class="stat"><span class="label">تارگت‌های عمومی فعال در بازه</span><strong>{{ number_format($stats['active_general_targets']) }}</strong><small>از {{ number_format($stats['general_targets']) }} تارگت عمومی ثبت‌شده</small></div>
<div class="stat"><span class="label">تارگت‌های محصولی فعال در بازه</span><strong>{{ number_format($stats['active_product_targets']) }}</strong><small>از {{ number_format($stats['product_targets']) }} تارگت محصولی ثبت‌شده</small></div>
<div class="stat"><span class="label">برندهای فعال</span><strong>{{ number_format($stats['brands']) }}</strong><small>تعداد برندهای فعال سامانه</small></div>
<div class="stat"><span class="label">محصولات فعال</span><strong>{{ number_format($stats['products']) }}</strong><small>در شرکت‌های پخش مجاز</small></div>
<div class="stat"><span class="label">ویزیتورهای فعال</span><strong>{{ number_format($stats['visitors']) }}</strong><small>در شرکت‌های پخش مجاز</small></div>
<div class="stat"><span class="label">شرکت‌های پخش فعال</span><strong>{{ number_format($stats['companies']) }}</strong><small>در محدوده دسترسی حساب</small></div>
<div class="stat"><span class="label">بارگذاری‌های فروش معتبر</span><strong>{{ number_format($stats['completed_imports']) }}</strong><small>مجموع بارگذاری‌های تکمیل‌شده</small></div>
<div class="stat"><span class="label">آخرین بروزرسانی فروش</span><strong style="font-size:17px">{{ $stats['last_import_at'] ? \Illuminate\Support\Carbon::parse($stats['last_import_at'])->locale('fa')->diffForHumans() : '—' }}</strong><small>آخرین فایل ثبت‌شده</small></div>
</div>
<div class="quick"><a class="btn btn-secondary btn-sm" href="{{ route('general-targets.index') }}">مدیریت تارگت عمومی</a><a class="btn btn-secondary btn-sm" href="{{ route('product-targets.index') }}">مدیریت تارگت محصولی</a><a class="btn btn-secondary btn-sm" href="{{ route('brands.index') }}">مدیریت برندها</a><a class="btn btn-secondary btn-sm" href="{{ route('products.index') }}">مدیریت محصولات</a><a class="btn btn-secondary btn-sm" href="{{ route('visitors.index') }}">مدیریت ویزیتورها</a></div>
<div class="panels">
<section class="panel"><h2>آخرین تارگت‌های عمومی</h2>@forelse($recentGeneralTargets as $target)<div class="item"><b>{{ $target->title }}</b><span>{{ $target->distributionCompany?->name }} · {{ $target->brand?->persian_name ?: $target->brand?->name ?: 'بدون برند' }} · {{ $target->status }}</span></div>@empty<div class="muted">تارگتی ثبت نشده است.</div>@endforelse</section>
<section class="panel"><h2>آخرین تارگت‌های محصولی</h2>@forelse($recentProductTargets as $target)<div class="item"><b>{{ $target->title }}</b><span>{{ $target->distributionCompany?->name }} · {{ $target->product?->name }} · {{ $target->product?->brand?->persian_name ?: $target->product?->brand?->name ?: 'بدون برند' }}</span></div>@empty<div class="muted">تارگتی ثبت نشده است.</div>@endforelse</section>
</div>
</main></div></div></body></html>