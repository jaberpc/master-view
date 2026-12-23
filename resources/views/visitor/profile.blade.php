@extends('visitor.layout')
@section('title','پروفایل من')
@section('content')
<header class="mv-header" style="justify-content:center"><h1 class="mv-title">پروفایل من　♙</h1></header>
<section class="mv-profile-hero">
  <div class="mv-profile-avatar">●</div>
  <h2 style="font-size:19px;margin:12px 0 4px">{{ $visitor->first_name }} {{ $visitor->last_name }}</h2>
  <div class="mv-muted">ویزیتور فروش</div>
</section>
<section class="mv-card" style="padding:4px 17px">
  <a class="mv-menu" href="#"><strong>✎　ویرایش اطلاعات کاربری</strong><span class="mv-back">‹</span></a>
  <a class="mv-menu" href="#"><strong>♙　تغییر رمز عبور</strong><span class="mv-back">‹</span></a>
  <a class="mv-menu" href="{{ route('visitor.notifications') }}"><strong>♧　تنظیمات اعلان‌ها</strong><span class="mv-back">‹</span></a>
  <div class="mv-menu"><strong>ⓘ　درباره برنامه</strong><span class="mv-back">‹</span></div>
  <div class="mv-menu"><strong>؟　راهنما</strong><span class="mv-back">‹</span></div>
</section>
<section class="mv-card" style="padding:5px 17px">
  <div class="mv-menu"><span>کد ویزیتور</span><strong>{{ $visitor->visitor_code }}</strong></div>
  <div class="mv-menu"><span>شرکت پخش</span><strong>{{ $visitor->distributionCompany?->name ?? '—' }}</strong></div>
  <div class="mv-menu"><span>استان</span><strong>{{ $visitor->province?->name ?? '—' }}</strong></div>
</section>
<form method="post" action="{{ route('logout') }}">@csrf<button class="mv-logout" type="submit">خروج از حساب کاربری　↪</button></form>
@endsection