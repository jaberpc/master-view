@extends('visitor.layout')
@section('title','گزارش‌ها')
@section('content')
@php
$count=$targets->count(); $done=$targets->where('progress_percent',100)->count(); $running=$targets->filter(fn($t)=>$t->progress_percent>0 && $t->progress_percent<100)->count(); $rest=$count-$done-$running;
$a=$done/max(1,$count)*100; $b=$a+$running/max(1,$count)*100;
@endphp
<header class="top" style="grid-template-columns:1fr"><h1><span class="b">@include('visitor.icon',['name'=>'reports','size'=>28])</span>گزارش‌ها</h1><span hidden>گزارش‌های فروش</span></header>
<nav class="seg">@foreach(['month'=>'ماهانه','season'=>'فصلی','year'=>'سالانه'] as $key=>$label)<a class="{{ $period===$key?'on':'' }}" href="{{ route('visitor.reports',['period'=>$key]) }}">{{ $label }}</a>@endforeach</nav>
<div class="card date" style="justify-content:center">@include('visitor.icon',['name'=>'cal','size'=>22])<b>@include('visitor.date',['date'=>now(),'format'=>'MMMM y'])</b></div>
<section class="card" style="text-align:center"><div style="display:flex;justify-content:center;align-items:center;gap:14px"><div><div class="m">مجموع فروش</div><div class="big g">{{ number_format($totalSales) }} کارتن</div></div><span class="g">@include('visitor.icon',['name'=>'gift','size'=>40])</span></div><hr style="border:0;border-top:1px solid #e6e8f4">
<div class="two"><div><span class="g">@include('visitor.icon',['name'=>'check','size'=>30])</span><span class="m">تارگت‌های تکمیل‌شده</span><b>{{ $done }}</b></div><div><span class="b">@include('visitor.icon',['name'=>'target','size'=>30])</span><span class="m">تعداد تارگت</span><b>{{ $count }}</b></div></div></section>
<section class="card"><div class="mv-chart-title">عملکرد تارگت‌ها</div><div style="display:flex;justify-content:space-between;align-items:center">
<div class="m" style="line-height:2.4"><div><span class="g">●</span> تکمیل‌شده ({{ $done }})</div><div><span class="b">●</span> در حال اجرا ({{ $running }})</div><div><span class="o">●</span> باقی‌مانده ({{ $rest }})</div></div>
<div style="width:140px;height:140px;border-radius:50%;display:grid;place-items:center;background:{{ $count ? "conic-gradient(#22b14c 0 {$a}%,#1f62f0 0 {$b}%,#fb920b 0)" : '#dfe1ee' }}"><div style="width:96px;height:96px;border-radius:50%;background:#fff;display:grid;place-content:center;text-align:center"><b class="big">{{ $count }}</b><span class="m">تارگت</span></div></div></div></section>
<details class="card"><summary class="row" style="padding:0;border:0">@include('visitor.icon',['name'=>'doc','size'=>24])جزئیات تارگت‌ها<span class="end">@include('visitor.icon',['name'=>'left','size'=>20])</span></summary>
@forelse($targets as $target)<a class="row" href="{{ route('visitor.targets.show',$target) }}">{{ $target->title }}<span class="end">{{ $target->progress_percent }}٪</span></a>@empty<p class="m">هنوز تارگتی وجود ندارد.</p>@endforelse
</details>
@endsection
