@extends('visitor.layout')
@section('title','اعلان‌ها')
@section('content')
<header class="mv-header"><a class="mv-back" href="{{ route('visitor.home') }}">→</a><h1 class="mv-title" style="flex:1">اعلان‌ها</h1><span class="mv-blue" style="font-size:25px">♧</span></header>
<section class="mv-card mv-empty"><div class="symbol">♧</div><strong>اعلان جدیدی ندارید</strong><p class="mv-muted">در حال حاضر سامانه زیرساخت ثبت اعلان برای نمایش پیام جدید ندارد.</p></section>
@endsection