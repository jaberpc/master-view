<!doctype html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#eef0ff"><title>@yield('title','پنل ویزیتور') | ماستر ویو</title>@vite(['resources/css/app.css'])</head>
<body><main class="mv-shell">
@yield('content')
</main>
<nav class="mv-nav" aria-label="ناوبری اصلی">
<a href="{{ route('visitor.profile') }}" class="{{ request()->routeIs('visitor.profile') ? 'active' : '' }}"><span class="nav-icon">♙</span><span>پروفایل</span></a>
<a href="{{ route('visitor.reports') }}" class="{{ request()->routeIs('visitor.reports') ? 'active' : '' }}"><span class="nav-icon">▥</span><span>گزارش‌ها</span></a>
<a href="{{ route('visitor.home') }}" class="{{ request()->routeIs('visitor.home','visitor.targets.show') ? 'active' : '' }}"><span class="nav-icon">⌂</span><span>خانه</span></a>
</nav>
@include('partials.jalali-date-picker')
</body></html>