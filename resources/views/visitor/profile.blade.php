@extends('visitor.layout')
@section('title','پروفایل من')
@section('content')
<header class="mv-header"><div><h1 class="mv-title">پروفایل من</h1><div class="mv-subtitle">اطلاعات حساب کاربری</div></div><span class="mv-avatar">♙</span></header>
<section class="mv-profile-hero"><div class="mv-profile-avatar">♟</div><h2 style="font-size:19px;margin:12px 0 4px">{{ $visitor->first_name }} {{ $visitor->last_name }}</h2><div class="mv-muted">ویزیتور فروش</div></section>
<section class="mv-card" style="padding:5px 17px">
  <div class="mv-menu"><span>نام و نام خانوادگی</span><strong>{{ $visitor->first_name }} {{ $visitor->last_name }}</strong></div>
  <div class="mv-menu"><span>کد ویزیتور</span><strong>{{ $visitor->visitor_code }}</strong></div>
  <div class="mv-menu"><span>شرکت پخش</span><strong>{{ $visitor->distributionCompany?->name ?? '—' }}</strong></div>
  <div class="mv-menu"><span>استان</span><strong>{{ $visitor->province?->name ?? '—' }}</strong></div>
</section>
<section class="mv-card" style="padding:5px 17px">
  <div class="mv-menu"><span>اطلاعات کاربری</span><strong>نمایش اطلاعات</strong></div>
  <div class="mv-menu"><span>تنظیمات اعلان‌ها</span><a class="mv-back" href="{{ route('visitor.notifications') }}">مشاهده اعلان‌ها ‹</a></div>
  <div class="mv-menu"><span>راهنما</span><strong>—</strong></div>
</section>
<form method="post" action="{{ route('logout') }}">@csrf<button class="mv-logout" type="submit">خروج از حساب کاربری　↪</button></form>
@endsection