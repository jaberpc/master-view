@extends('visitor.layout')
@section('title','جزئیات تارگت')
@section('content')
<header class="top"><a href="{{ route('visitor.home') }}" aria-label="بازگشت">@include('visitor.icon',['name'=>'back','size'=>28])</a><h1>جزئیات تارگت</h1></header>
<section class="card">
<h2 class="sec" style="margin:0"><span class="b">@include('visitor.icon',['name'=>'target','size'=>34])</span>{{ $target->title }}</h2>
<div class="date m" style="border-bottom:1px solid #e6e8f4;padding-bottom:12px">@include('visitor.icon',['name'=>'cal','size'=>20])<span>@include('visitor.date',['date'=>$target->start_date,'format'=>'d MMMM']) تا @include('visitor.date',['date'=>$target->end_date,'format'=>'d MMMM y'])</span></div>
<div style="display:flex;align-items:center;justify-content:space-between;gap:8px"><div><div class="amt"><span class="b">@include('visitor.icon',['name'=>'target','size'=>26])</span><div><b>مقدار هدف</b><strong>{{ number_format($target->target_quantity) }} کارتن</strong></div></div><div class="amt"><span class="g">@include('visitor.icon',['name'=>'coins','size'=>26])</span><div><b>مقدار تحقق‌یافته</b><strong>{{ number_format($target->achieved_quantity) }} کارتن</strong></div></div><div class="amt"><span class="o">@include('visitor.icon',['name'=>'coins','size'=>26])</span><div><b>مقدار باقی‌مانده</b><strong>{{ number_format(max(0,$target->target_quantity-$target->achieved_quantity)) }} کارتن</strong></div></div></div><div style="zoom:1.6">@include('visitor.ring',['value'=>$target->progress_percent,'label'=>true])</div></div>
@if($target->reward_earned && $target->reward_amount > 0)<div class="pill" style="display:block;text-align:center;padding:12px;margin-bottom:10px">پاداش محقق‌شده: {{ number_format($target->reward_amount) }} تومان</div>@endif
<div class="pill" style="display:block;text-align:center;padding:12px">{{ max(0,(int) now()->startOfDay()->diffInDays($target->end_date,false)) }} روز تا پایان تارگت باقی مانده است</div>
</section>
<section class="card">
<div class="mv-chart-title">روند پیشرفت فروش</div>
  @if($daily->isEmpty())
    <div class="mv-empty">هنوز فروشی برای این تارگت ثبت نشده است.</div>
  @else
    @php
      $sum = 0; $n = $daily->count();
      $pts = $daily->sortBy('date')->values()->map(function ($d, $i) use (&$sum, $n, $target) {
          $sum += $d['quantity'];
          return ['x' => $n > 1 ? 50 + $i * 270 / ($n - 1) : 185, 'y' => 140 - min(100, $sum / max(1, $target->target_quantity) * 100) * 1.25, 'date' => \Illuminate\Support\Carbon::parse($d['date'])];
      });
      $line = $pts->map(fn ($p) => $p['x'].','.$p['y'])->implode(' ');
    @endphp
    <svg viewBox="0 0 340 170" direction="ltr" style="width:100%" role="img" aria-label="نمودار روند فروش">
      @foreach([0,20,40,60,80,100] as $g)<line x1="40" x2="334" y1="{{ 140-$g*1.25 }}" y2="{{ 140-$g*1.25 }}" stroke="#dfe2f0" stroke-dasharray="3 4"/><text x="32" y="{{ 144-$g*1.25 }}" text-anchor="end" font-size="10" fill="#59617f">{{ $g }}٪</text>@endforeach
      <polygon points="{{ $pts->first()['x'] }},140 {{ $line }} {{ $pts->last()['x'] }},140" fill="#1f62f0" opacity=".18"/>
      <polyline points="{{ $line }}" fill="none" stroke="#1f62f0" stroke-width="3"/>
      @foreach($pts as $p)<circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="4" fill="#fff" stroke="#1f62f0" stroke-width="2.5"/>@if($loop->first || $loop->last || $loop->index % max(1, intdiv($n, 4)) === 0)<text x="{{ $p['x'] }}" y="160" text-anchor="middle" font-size="10" fill="#59617f">@include('visitor.date',['date'=>$p['date'],'format'=>'d MMM'])</text>@endif @endforeach
    </svg>
  @endif
</section>
@endsection
