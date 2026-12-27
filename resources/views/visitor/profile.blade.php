@extends('visitor.layout')
@section('title','پروفایل من')
@section('content')
<header class="top" style="grid-template-columns:1fr"><h1>@include('visitor.icon',['name'=>'user','size'=>28])پروفایل من</h1></header>
@if(session('success'))<div class="card" style="color:#166534">{{ session('success') }}</div>@endif
@if(!$authProfileComplete)
<section class="card" style="padding:18px"><h2>تکمیل اطلاعات پروفایل</h2><p class="m">شماره موبایل شما تأیید شده است. اطلاعات زیر را بررسی و تکمیل کنید تا ورودهای بعدی فعال شود.</p>
@if($errors->any())<div class="m" style="color:#b42336">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('visitor.profile.complete') }}">@csrf
<label>نام<input name="first_name" value="{{ old('first_name',$visitor->first_name) }}" required maxlength="100"></label>
<label>نام خانوادگی<input name="last_name" value="{{ old('last_name',$visitor->last_name) }}" required maxlength="100"></label>
<label>کد ملی<input name="national_id" value="{{ old('national_id',$visitor->national_id) }}" inputmode="numeric" maxlength="10" required></label>
<label>شماره موبایل تأییدشده<input value="{{ $visitor->mobile_number }}" readonly></label>
<button class="mv-logout" type="submit">ثبت و تکمیل پروفایل</button></form></section>
@else
<section class="mv-profile-hero"><div class="mv-profile-avatar">@include('visitor.icon',['name'=>'user','size'=>62])</div><h2 style="font-size:20px;margin:12px 0 2px">{{ $visitor->first_name }} {{ $visitor->last_name }}</h2><div class="m">ویزیتور فروش</div></section>
<section class="card" style="padding:4px 16px">
<details><summary class="row">@include('visitor.icon',['name'=>'edit','size'=>24])اطلاعات کاربری<span class="end">@include('visitor.icon',['name'=>'left','size'=>18])</span></summary><p class="m">کد پرسنلی ویزیتور: {{ $visitor->visitor_code }}<br>شرکت پخش: {{ $visitor->distributionCompany?->name ?? '—' }}<br>استان: {{ $visitor->province?->name ?? '—' }}</p></details>
<div class="row">@include('visitor.icon',['name'=>'lock','size'=>24])تغییر رمز عبور<span class="end m">به‌زودی</span></div>
<a class="row" href="{{ route('visitor.notifications') }}">@include('visitor.icon',['name'=>'bell','size'=>24])اعلان‌ها<span class="end">@include('visitor.icon',['name'=>'left','size'=>18])</span></a>
<div class="row">@include('visitor.icon',['name'=>'info','size'=>24])درباره برنامه<span class="end m">به‌زودی</span></div><div class="row">@include('visitor.icon',['name'=>'help','size'=>24])راهنما<span class="end m">به‌زودی</span></div></section>
<form method="post" action="{{ route('logout') }}">@csrf<button class="mv-logout" type="submit">خروج از حساب کاربری</button></form>
@endif
@endsection
