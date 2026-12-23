@extends('visitor.layout')
@section('title','جزئیات تارگت')
@section('content')
<header class="mv-header"><a class="mv-back" href="{{ route('visitor.home') }}">→</a><h1 class="mv-title" style="flex:1">جزئیات تارگت</h1><span class="mv-blue" style="font-size:25px">◎</span></header>
<section class="mv-card">
  <div class="mv-target-name" style="font-size:18px">{{ $target->title }}</div>
  <div class="mv-target-date" style="font-size:12px;margin:8px 0 18px">از <time datetime="{{ $target->start_date->format('Y-m-d') }}" data-jalali-date>{{ $target->start_date->format('Y-m-d') }}</time> تا <time datetime="{{ $target->end_date->format('Y-m-d') }}" data-jalali-date>{{ $target->end_date->format('Y-m-d') }}</time></div>
  <div style="display:flex;align-items:center;gap:20px"><div class="mv-ring" style="--p:{{ $target->progress_percent }};width:112px;height:112px"><span style="font-size:22px">{{ $target->progress_percent }}٪</span></div><div><div class="mv-muted">پیشرفت تارگت</div><div class="mv-metric mv-green">{{ number_format($target->achieved_quantity,3) }}</div><div class="mv-muted">از {{ number_format($target->target_quantity,3) }} کارتن</div></div></div>
</section>
<section class="mv-card"><div class="mv-menu"><span>محصول</span><strong>{{ $target->product?->name ?? '—' }}</strong></div><div class="mv-menu"><span>برند</span><strong>{{ $target->product?->brand?->name ?? '—' }}</strong></div><div class="mv-menu"><span>مقدار هدف</span><strong>{{ number_format($target->target_quantity,3) }} کارتن</strong></div><div class="mv-menu"><span>فروش تحقق‌یافته</span><strong>{{ number_format($target->achieved_quantity,3) }} کارتن</strong></div></section>
<div class="mv-section-title">روند فروش ثبت‌شده</div>
<section class="mv-card">
@if($daily->isEmpty())<div class="mv-empty">هنوز فروشی برای این تارگت ثبت نشده است.</div>
@else
  @foreach($daily as $point)<div class="mv-menu"><span><time datetime="{{ $point['date'] }}" data-jalali-date>{{ $point['date'] }}</time></span><strong>{{ number_format($point['quantity'],3) }} کارتن</strong></div>@endforeach
@endif
</section>
@endsection