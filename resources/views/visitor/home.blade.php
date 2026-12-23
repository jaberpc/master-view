@extends('visitor.layout')
@section('title','خانه')
@section('content')
<header class="mv-header">
  <a class="mv-avatar" href="{{ route('visitor.profile') }}" aria-label="پروفایل">♟</a>
  <div style="flex:1"><h1 class="mv-title">سلام {{ $visitor->first_name }} {{ $visitor->last_name }} 👋</h1><div class="mv-subtitle">به پنل ویزیتور خوش آمدید</div></div>
  <a class="mv-icon-btn" href="{{ route('visitor.notifications') }}" aria-label="اعلان‌ها">♧<i class="mv-dot"></i></a>
</header>
<section class="mv-card mv-summary">
  <div><div class="mv-green" style="font-size:25px">♔</div><div class="mv-metric mv-green">{{ number_format($reward['amount']) }}</div><div class="mv-muted">پاداش تعریف‌شده (تومان)</div></div>
  <div><div class="mv-blue" style="font-size:25px">▦</div><div class="mv-metric">{{ number_format($targetCount) }}</div><div class="mv-muted">تارگت فعال محصول</div></div>
</section>
<div class="mv-section-title"><span>تارگت‌های فعال</span><span class="mv-blue">◎</span></div>
@if($targets->isEmpty())
  <section class="mv-card mv-empty"><div class="symbol">◎</div><strong>در حال حاضر تارگت فعالی ندارید</strong><p class="mv-muted">پس از تخصیص تارگت و ثبت گزارش فروش، اطلاعات این بخش نمایش داده می‌شود.</p></section>
@else
  @foreach($targets as $target)
    <a class="mv-card mv-target" href="{{ route('visitor.targets.show',$target) }}">
      <div class="mv-ring {{ $loop->index % 3 === 1 ? 'blue' : ($loop->index % 3 === 2 ? 'orange' : '') }}" style="--p:{{ $target->progress_percent }}"><span>{{ $target->progress_percent }}٪</span></div>
      <div class="mv-target-info">
        <div class="mv-target-name">{{ $target->title }}</div>
        <div class="mv-target-date">از <time datetime="{{ $target->start_date->format('Y-m-d') }}" data-jalali-date>{{ $target->start_date->format('Y-m-d') }}</time> تا <time datetime="{{ $target->end_date->format('Y-m-d') }}" data-jalali-date>{{ $target->end_date->format('Y-m-d') }}</time></div>
        <span class="mv-pill">{{ $target->remaining_days }} روز باقی‌مانده</span>
      </div>
      <span style="font-size:24px;color:#1c2a52">‹</span>
    </a>
  @endforeach
@endif
<section class="mv-card mv-progress-card">
  <div class="mv-section-title" style="margin:0 0 12px">عملکرد کلی تارگت‌ها</div>
  <div class="mv-progress-head"><strong>{{ $progress }}٪ پیشرفت</strong><span class="mv-muted">{{ number_format($targetCount) }} تارگت</span></div>
  <div style="height:10px;background:#e7eaf3;border-radius:20px;margin-top:12px;overflow:hidden"><div style="height:100%;width:{{ $progress }}%;background:linear-gradient(90deg,#2c68ef,#22b65c);border-radius:20px"></div></div>
  <p class="mv-muted" style="margin:10px 0 0">محاسبه بر اساس فروش ثبت‌شده برای تارگت‌های محصول است.</p>
</section>
@endsection