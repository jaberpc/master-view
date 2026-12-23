@extends('visitor.layout')
@section('title','گزارش‌ها')
@section('content')
<header class="mv-header"><div><h1 class="mv-title">گزارش‌های فروش</h1><div class="mv-subtitle">مرور عملکرد و میزان تحقق تارگت‌ها</div></div><span class="mv-blue" style="font-size:28px">▥</span></header>
<section class="mv-card">
  <div style="display:flex;gap:6px;background:#f1f3fb;padding:5px;border-radius:14px">
    @foreach(['month'=>'ماهانه','season'=>'فصلی','year'=>'سالانه'] as $key=>$label)
      <a href="{{ route('visitor.reports',['period'=>$key]) }}" style="flex:1;text-align:center;padding:9px 4px;border-radius:11px;font-size:12px;font-weight:700;{{ $period===$key?'background:#2854db;color:#fff;box-shadow:0 3px 8px #2848b633':'color:#5d6682' }}">{{ $label }}</a>
    @endforeach
  </div>
  <div style="text-align:center;padding:18px 0 8px"><div class="mv-muted">مجموع فروش ثبت‌شده در دوره</div><div class="mv-metric mv-green">{{ number_format($totalSales,3) }}</div><div class="mv-muted">کارتن</div></div>
  <div class="mv-summary" style="padding:10px 0"><div><div class="mv-metric">{{ number_format($targets->count()) }}</div><div class="mv-muted">تارگت‌های محصول</div></div><div><div class="mv-metric mv-blue">{{ number_format($achievedTotal,3) }}</div><div class="mv-muted">فروش تحقق‌یافته کل (کارتن)</div></div></div>
</section>
<div class="mv-section-title">روند فروش روزانه</div>
<section class="mv-card">
@if($daily->isEmpty())
  <div class="mv-empty"><div class="symbol">▥</div><strong>داده‌ای برای این بازه ثبت نشده است</strong><p class="mv-muted">پس از بارگذاری گزارش فروش، نمودار در این قسمت نمایش داده می‌شود.</p></div>
@else
  @php($max = max(1, (float) $daily->max('quantity')))
  <div style="display:flex;align-items:flex-end;gap:7px;height:170px;padding:12px 4px 0;border-bottom:1px solid #e5e8f2">
  @foreach($daily as $point)
    <div style="flex:1;min-width:0;height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:7px">
      <span style="font-size:9px;color:#5e6885">{{ number_format($point['quantity'],1) }}</span>
      <div style="width:100%;max-width:28px;height:{{ max(5,($point['quantity']/$max)*105) }}px;background:linear-gradient(180deg,#3270f4,#1e43c2);border-radius:8px 8px 2px 2px"></div>
      <span class="mv-muted" style="font-size:9px"><time datetime="{{ $point['date'] }}" data-jalali-date>{{ $point['date'] }}</time></span>
    </div>
  @endforeach
  </div>
@endif
</section>
<div class="mv-section-title">عملکرد تارگت‌ها</div>
@forelse($targets as $target)
<section class="mv-card" style="margin-bottom:10px"><div class="mv-progress-head"><strong>{{ $target->title }}</strong><b class="mv-blue">{{ $target->progress_percent }}٪</b></div><div style="height:8px;background:#e8eaf3;border-radius:20px;margin:12px 0;overflow:hidden"><div style="height:100%;width:{{ $target->progress_percent }}%;background:#285ee5;border-radius:20px"></div></div><div class="mv-muted">فروش {{ number_format($target->achieved_quantity,3) }} از {{ number_format($target->target_quantity,3) }} کارتن</div></section>
@empty<section class="mv-card mv-empty">هنوز تارگتی برای نمایش وجود ندارد.</section>@endforelse
@endsection