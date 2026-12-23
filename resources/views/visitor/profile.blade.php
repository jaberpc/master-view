@extends('visitor.layout')
@section('title','پروفایل من')
@section('content')
<header class="top" style="grid-template-columns:1fr"><h1>@include('visitor.icon',['name'=>'user','size'=>28])پروفایل من</h1></header>
<section class="mv-profile-hero"><div class="mv-profile-avatar">@include('visitor.icon',['name'=>'user','size'=>62])</div><h2 style="font-size:20px;margin:12px 0 2px">{{ $visitor->first_name }} {{ $visitor->last_name }}</h2><div class="m">ویزیتور فروش</div></section>
<section class="card" style="padding:4px 16px">
<details><summary class="row">@include('visitor.icon',['name'=>'edit','size'=>24])اطلاعات کاربری<span class="end">@include('visitor.icon',['name'=>'left','size'=>18])</span></summary><p class="m">کد ویزیتور: {{ $visitor->visitor_code }}<br>شرکت پخش: {{ $visitor->distributionCompany?->name ?? '—' }}<br>استان: {{ $visitor->province?->name ?? '—' }}</p></details>
<div class="row">@include('visitor.icon',['name'=>'lock','size'=>24])تغییر رمز عبور<span class="end m">به‌زودی</span></div>
<a class="row" href="{{ route('visitor.notifications') }}">@include('visitor.icon',['name'=>'bell','size'=>24])اعلان‌ها<span class="end">@include('visitor.icon',['name'=>'left','size'=>18])</span></a>
<div class="row">@include('visitor.icon',['name'=>'info','size'=>24])درباره برنامه<span class="end m">به‌زودی</span></div><div class="row">@include('visitor.icon',['name'=>'help','size'=>24])راهنما<span class="end m">به‌زودی</span></div>
</section>
<form method="post" action="{{ route('logout') }}">@csrf<button class="mv-logout" type="submit">خروج از حساب کاربری</button></form>
@endsection
