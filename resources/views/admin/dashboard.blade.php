<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>داشبورد مدیریتی</title>
@include('partials.admin-shell-styles')
<style>
.dashboard{max-width:1360px;margin:0 auto;padding:28px 26px 40px}
.dashboard-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;margin-bottom:24px}
.dashboard-heading h1{margin:0 0 5px!important;font-size:25px!important;color:#172033}
.dashboard-subtitle{color:#64748b;font-size:12px}
.dashboard-kicker{display:inline-flex;align-items:center;gap:7px;margin-bottom:8px;color:#1d4ed8;font-size:11px;font-weight:700}
.dashboard-kicker:before{content:"";width:7px;height:7px;border-radius:50%;background:#2563eb;box-shadow:0 0 0 4px #dbeafe}
.dashboard-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px;margin:0 0 22px}
.dashboard-stat{position:relative;overflow:hidden;min-height:132px;padding:18px 19px;background:#fff;border:1px solid #e5eaf1;border-radius:13px;box-shadow:0 3px 12px rgba(15,23,42,.035)}
.dashboard-stat:after{content:"";position:absolute;top:0;right:0;width:3px;height:100%;background:#94a3b8}
.dashboard-stat.blue:after{background:#2563eb}.dashboard-stat.teal:after{background:#0d9488}.dashboard-stat.violet:after{background:#7c3aed}.dashboard-stat.amber:after{background:#d97706}
.dashboard-stat-label{display:block;color:#64748b;font-size:12px;font-weight:600}
.dashboard-stat-value{display:block;margin:11px 0 5px;color:#172033;font-size:29px;font-weight:700;line-height:1.25;font-variant-numeric:tabular-nums}
.dashboard-stat-value.date{font-size:17px;line-height:1.8}
.dashboard-stat-note{display:block;color:#94a3b8;font-size:11px}
.dashboard-section-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 13px}
.dashboard-section-head h2{margin:0!important;font-size:15px!important;color:#172033}
.dashboard-section-caption{font-size:11px;color:#94a3b8}
.dashboard-actions{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-bottom:25px}
.dashboard-action{display:flex;align-items:center;justify-content:space-between;gap:8px;min-height:54px;padding:11px 13px;border:1px solid #e2e8f0;border-radius:10px;background:#fff;color:#334155;text-decoration:none;font-size:12px;font-weight:700;transition:border-color .15s,background .15s,transform .15s}
.dashboard-action:hover{background:#f8faff;border-color:#bfcef5;color:#1d4ed8;transform:translateY(-1px)}
.dashboard-action-mark{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;flex:0 0 28px;border-radius:8px;background:#eff4ff;color:#1d4ed8;font-size:15px}
.dashboard-action-arrow{color:#94a3b8;font-size:16px}
.dashboard-panels{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.dashboard-panel{min-width:0;padding:18px 19px;background:#fff;border:1px solid #e5eaf1;border-radius:13px;box-shadow:0 3px 12px rgba(15,23,42,.035)}
.dashboard-list{margin:0;padding:0;list-style:none}
.dashboard-list-item{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;padding:13px 0;border-top:1px solid #f0f2f6}
.dashboard-list-item:first-child{border-top:0}
.dashboard-list-title{display:block;margin-bottom:4px;color:#263449;font-size:12px;font-weight:700;overflow-wrap:anywhere}
.dashboard-list-meta{display:block;color:#8491a3;font-size:11px;line-height:1.9}
.dashboard-list-index{display:inline-flex;align-items:center;justify-content:center;width:25px;height:25px;flex:0 0 25px;border-radius:7px;background:#f1f5f9;color:#64748b;font-size:10px;font-weight:700}
.dashboard-empty{padding:24px 8px;text-align:center;color:#94a3b8;font-size:12px}
@media(max-width:1050px){.dashboard-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.dashboard-actions{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:700px){.dashboard{padding:20px 14px 30px}.dashboard-heading h1{font-size:21px!important}.dashboard-panels{grid-template-columns:1fr}.dashboard-actions{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:420px){.dashboard-stats{gap:9px}.dashboard-stat{min-height:120px;padding:13px}.dashboard-stat-value{font-size:24px}.dashboard-stat-value.date{font-size:15px}.dashboard-actions{grid-template-columns:1fr}.dashboard-section-head{align-items:flex-start;flex-direction:column;gap:3px}}
</style>
</head>
<body>
@include('partials.top-header')
<div class="layout">
<aside class="sidebar">
<div class="brand">مدیریت سامانه</div>
<nav class="nav">@include('partials.sidebar-links', ['active' => 'dashboard'])</nav>
</aside>
<div class="main">
<main class="dashboard">
<header class="dashboard-heading">
<div>
<div class="dashboard-kicker">نمای کلی سامانه</div>
<h1>داشبورد مدیریتی</h1>
<div class="dashboard-subtitle">خلاصه وضعیت تارگت‌ها، اطلاعات پایه و بارگذاری‌های فروش</div>
</div>
</header>

<section aria-label="شاخص‌های مدیریتی">
<div class="dashboard-stats">
<div class="dashboard-stat blue"><span class="dashboard-stat-label">تارگت‌های عمومی فعال در بازه</span><strong class="dashboard-stat-value">{{ number_format($stats['active_general_targets']) }}</strong><span class="dashboard-stat-note">از {{ number_format($stats['general_targets']) }} تارگت عمومی ثبت‌شده</span></div>
<div class="dashboard-stat violet"><span class="dashboard-stat-label">تارگت‌های محصولی فعال در بازه</span><strong class="dashboard-stat-value">{{ number_format($stats['active_product_targets']) }}</strong><span class="dashboard-stat-note">از {{ number_format($stats['product_targets']) }} تارگت محصولی ثبت‌شده</span></div>
<div class="dashboard-stat teal"><span class="dashboard-stat-label">برندهای فعال</span><strong class="dashboard-stat-value">{{ number_format($stats['brands']) }}</strong><span class="dashboard-stat-note">تعداد برندهای فعال سامانه</span></div>
<div class="dashboard-stat amber"><span class="dashboard-stat-label">محصولات فعال</span><strong class="dashboard-stat-value">{{ number_format($stats['products']) }}</strong><span class="dashboard-stat-note">در شرکت‌های پخش مجاز</span></div>
<div class="dashboard-stat blue"><span class="dashboard-stat-label">ویزیتورهای فعال</span><strong class="dashboard-stat-value">{{ number_format($stats['visitors']) }}</strong><span class="dashboard-stat-note">در شرکت‌های پخش مجاز</span></div>
<div class="dashboard-stat teal"><span class="dashboard-stat-label">شرکت‌های پخش فعال</span><strong class="dashboard-stat-value">{{ number_format($stats['companies']) }}</strong><span class="dashboard-stat-note">در محدوده دسترسی حساب</span></div>
<div class="dashboard-stat violet"><span class="dashboard-stat-label">بارگذاری‌های فروش معتبر</span><strong class="dashboard-stat-value">{{ number_format($stats['completed_imports']) }}</strong><span class="dashboard-stat-note">مجموع بارگذاری‌های تکمیل‌شده</span></div>
<div class="dashboard-stat amber"><span class="dashboard-stat-label">آخرین بروزرسانی فروش</span><strong class="dashboard-stat-value date">{{ $stats['last_import_at'] ? \Illuminate\Support\Carbon::parse($stats['last_import_at'])->locale('fa')->diffForHumans() : '—' }}</strong><span class="dashboard-stat-note">آخرین فایل ثبت‌شده</span></div>
</div>
</section>

<section aria-label="دسترسی سریع">
<div class="dashboard-section-head"><h2>دسترسی سریع</h2><span class="dashboard-section-caption">میان‌بر بخش‌های پرکاربرد مدیریت</span></div>
<div class="dashboard-actions">
<a class="dashboard-action" href="{{ route('general-targets.index') }}"><span>مدیریت تارگت عمومی</span><span class="dashboard-action-mark">◎</span></a>
<a class="dashboard-action" href="{{ route('product-targets.index') }}"><span>مدیریت تارگت محصولی</span><span class="dashboard-action-mark">▦</span></a>
<a class="dashboard-action" href="{{ route('brands.index') }}"><span>مدیریت برندها</span><span class="dashboard-action-mark">◇</span></a>
<a class="dashboard-action" href="{{ route('products.index') }}"><span>مدیریت محصولات</span><span class="dashboard-action-mark">□</span></a>
<a class="dashboard-action" href="{{ route('visitors.index') }}"><span>مدیریت ویزیتورها</span><span class="dashboard-action-mark">♙</span></a>
</div>
</section>

<section aria-label="آخرین فعالیت‌ها">
<div class="dashboard-section-head"><h2>آخرین تارگت‌های ثبت‌شده</h2><span class="dashboard-section-caption">آخرین موارد ثبت‌شده در محدوده دسترسی حساب</span></div>
<div class="dashboard-panels">
<section class="dashboard-panel">
<div class="dashboard-section-head"><h2>تارگت‌های عمومی</h2><span class="dashboard-section-caption">۵ مورد اخیر</span></div>
@forelse($recentGeneralTargets as $target)
<div class="dashboard-list-item"><div><span class="dashboard-list-title">{{ $target->title }}</span><span class="dashboard-list-meta">{{ $target->distributionCompany?->name }} · {{ $target->brand?->persian_name ?: $target->brand?->name ?: 'بدون برند' }} · {{ $target->status }}</span></div></div>
@empty
<div class="dashboard-empty">تارگتی ثبت نشده است.</div>
@endforelse
</section>
<section class="dashboard-panel">
<div class="dashboard-section-head"><h2>تارگت‌های محصولی</h2><span class="dashboard-section-caption">۵ مورد اخیر</span></div>
@forelse($recentProductTargets as $target)
<div class="dashboard-list-item"><div><span class="dashboard-list-title">{{ $target->title }}</span><span class="dashboard-list-meta">{{ $target->distributionCompany?->name }} · {{ $target->product?->name }} · {{ $target->product?->brand?->persian_name ?: $target->product?->brand?->name ?: 'بدون برند' }}</span></div></div>
@empty
<div class="dashboard-empty">تارگتی ثبت نشده است.</div>
@endforelse
</section>
</div>
</section>
</main>
</div>
</div>
</body>
</html>