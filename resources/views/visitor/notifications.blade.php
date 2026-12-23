@extends('visitor.layout')
@section('title','اعلان‌ها')
@section('content')
<header class="top"><a href="{{ route('visitor.home') }}" aria-label="بازگشت">@include('visitor.icon',['name'=>'back','size'=>28])</a><h1>@include('visitor.icon',['name'=>'bell','size'=>26])اعلان‌ها</h1></header>
<div class="seg"><span class="on">همه</span><span>خوانده شده</span></div>
<section class="card mv-empty"><strong>اعلان جدیدی ندارید</strong></section>
@endsection
