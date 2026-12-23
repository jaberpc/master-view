@extends('visitor.layout')
@section('title','جزئیات تارگت')
@section('content')
<header class="mv-header"><a class="mv-back" href="{{ route('visitor.home') }}" aria-label="بازگشت" style="font-size:26px">→</a><h1 class="mv-title" style="flex:1;text-align:center">جزئیات تارگت</h1><span class="mv-blue" style="font-size:26px">◎</span></header>
<section class="mv-card" style="padding:20px 17px">
  <div style="display:flex;align-items:center;justify-content:space-between;gap:8px"><div class="mv-target-name" style="font-size:19px">{{ $target->title }}</div><span class="mv-blue" style="font-size:25px">◎</span></div>
  <div class="mv-target-date" style="font-size:12px;margin:5px 0 17px">از <time datetime="{{ $target->start_date->format('Y-m-d') }}" data-jalali-date>{{ $target->start_date->format('Y-m-d') }}</time> تا <time datetime="{{ $target->end_date->format('Y-m-d') }}" data-jalali-date>{{ $target->end_date->format('Y-m-d') }}</time></div>
  <div style="height:1px;background:#e8eaf3;margin-bottom:18px"></div>
  <div style="display:grid;grid-template-columns:1fr 1fr;align-items:center;gap:12px">
    <div class="mv-ring" style="--p:{{ $target->progress_percent }};width:150px;height:150px;margin:auto"><span style="font-size:27px">{{ $target->progress_percent }}٪<small style="display:block;font-size:12px;color:#68718c;font-weight:400">پیشرفت</small></span></div>
    <div>
      <div class="mv-menu" style="display:block"><span style="display:block">مبلغ هدف / مقدار هدف</span><strong style="display:block;margin-top:5px">{{ number_format($target->target_quantity,3) }} کارتن</strong></div>
      <div class="mv-menu" style="display:block"><span style="display:block">مبلغ تحقق‌یافته</span><strong class="mv-green" style="display:block;margin-top:5px">{{ number_format($target->achieved_quantity,3) }} کارتن</strong></div>
      <div class="mv-menu" style="display:block"><span style="display:block">مبلغ باقی‌مانده</span><strong style="display:block;margin-top:5px">{{ number_format(max(0,$target->target_quantity-$target->achieved_quantity),3) }} کارتن</strong></div>
    </div>
  </div>
  <div style="margin-top:16px;padding:12px;border-radius:14px;background:#e5f8e9;color:#087b2b;font-weight:700;text-align:center">{{ $target->remaining_days }} روز تا پایان تارگت باقی مانده است</div>
</section>
<section class="mv-card">
  <div class="mv-chart-title">روند پیشرفت فروش</div>
  @if($daily->isEmpty())
    <div class="mv-empty">هنوز فروشی برای این تارگت ثبت نشده است.</div>
  @else
    @php
      $values = $daily->pluck('quantity')->map(fn($v)=>(float)$v)->values();
      $maxValue = max(1,$values->max());
      $count = max(1,$values->count()-1);
      $coords = $values->map(fn($v,$i)=>(int)(20+($i/$count)*320).','.(int)(145-(($v/$maxValue)*112)))->implode(' ');
    @endphp
    <svg class="mv-chart" viewBox="0 0 360 190" role="img" aria-label="نمودار روند فروش">
      <defs><linearGradient id="salesFill" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#2670ed" stop-opacity=".28"/><stop offset="1" stop-color="#2670ed" stop-opacity=".02"/></linearGradient></defs>
      @foreach([35,70,105,140] as $y)<line x1="18" y1="{{ $y }}" x2="344" y2="{{ $y }}" stroke="#e5e8f2" stroke-dasharray="3 4"/><text x="8" y="{{ $y+4 }}" font-size="9" fill="#77809a">{{ 100-(($y-35)/105*100) }}٪</text>@endforeach
      <polygon points="20,145 {{ $coords }} 340,145" fill="url(#salesFill)"/>
      <polyline points="{{ $coords }}" fill="none" stroke="#1768e8" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
      @foreach($values as $i=>$value)<circle cx="{{ 20+($i/$count)*320 }}" cy="{{ 145-(($value/$maxValue)*112) }}" r="4.5" fill="#fff" stroke="#1768e8" stroke-width="3"/>@endforeach
    </svg>
    <div style="display:flex;justify-content:space-between;gap:4px;overflow:hidden">
      @foreach($daily as $point)<span class="mv-muted" style="font-size:9px;white-space:nowrap"><time datetime="{{ $point['date'] }}" data-jalali-date>{{ $point['date'] }}</time></span>@endforeach
    </div>
  @endif
</section>
<section class="mv-card" style="padding:8px 16px">
  <div class="mv-menu"><span>محصول</span><strong>{{ $target->product?->name ?? '—' }}</strong></div>
  <div class="mv-menu"><span>برند</span><strong>{{ $target->product?->brand?->name ?? '—' }}</strong></div>
</section>
@endsection