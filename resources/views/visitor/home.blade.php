@extends('visitor.layout')
@section('title','خانه')
@section('content')
<header class="mv-header">
  <a class="mv-icon-btn" href="{{ route('visitor.notifications') }}" aria-label="اعلان‌ها">
    <svg viewBox="0 0 24 24" width="27" height="27" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg><i class="mv-dot"></i>
  </a>
  <div class="mv-header-greeting"><h1 class="mv-title">سلام {{ $visitor->first_name }} {{ $visitor->last_name }} 👋</h1></div>
  <a class="mv-avatar" href="{{ route('visitor.profile') }}" aria-label="پروفایل">
    <svg viewBox="0 0 24 24" width="30" height="30" fill="currentColor" aria-hidden="true"><circle cx="12" cy="8" r="4.1"/><path d="M4.2 20.2c.4-4.1 3.5-6.3 7.8-6.3s7.4 2.2 7.8 6.3c.1.8-.5 1.3-1.3 1.3H5.5c-.8 0-1.4-.5-1.3-1.3Z"/></svg>
  </a>
</header>
<section class="mv-card mv-summary" aria-label="خلاصه عملکرد">
  <div class="mv-summary-item">
    <svg class="mv-summary-icon mv-green" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 11h16v16H8z"/><path d="M5 11h22v5H5z"/><path d="M16 11v16"/><path d="M16 11c-5 0-8-2-8-5 0-2 2-3 4-2 2 1 4 7 4 7Z"/><path d="M16 11c5 0 8-2 8-5 0-2-2-3-4-2-2 1-4 7-4 7Z"/></svg>
    <div class="mv-metric mv-green">{{ number_format($reward['amount']) }}</div>
    <div class="mv-muted">میزان پاداش (تومان)</div>
  </div>
  <div class="mv-summary-item">
    <svg class="mv-summary-icon mv-blue" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="7" width="22" height="22" rx="3"/><path d="M10 3v7M22 3v7M5 13h22"/><path d="M11 18h3M18 18h3M11 23h3M18 23h3"/></svg>
    <div class="mv-metric">{{ number_format($targetCount) }}</div>
    <div class="mv-muted">تارگت فعال</div>
  </div>
</section>
<div class="mv-section-title"><span>تارگت‌های فعال</span><span class="mv-blue" aria-hidden="true">◎</span></div>
@if($targets->isEmpty())
  <section class="mv-card mv-empty"><div class="symbol">◎</div><strong>در حال حاضر تارگت فعالی ندارید</strong><p class="mv-muted">پس از تخصیص تارگت و ثبت گزارش فروش، اطلاعات این بخش نمایش داده می‌شود.</p></section>
@else
  @foreach($targets as $target)
    <a class="mv-card mv-target" href="{{ route('visitor.targets.show',$target) }}">
      <div class="mv-ring {{ $loop->index % 3 === 1 ? 'blue' : ($loop->index % 3 === 2 ? 'orange' : '') }}" style="--p:{{ $target->progress_percent }}"><span>{{ $target->progress_percent }}٪</span></div>
      <div class="mv-target-info">
        <div class="mv-target-name">{{ $target->title }}</div>
        <div class="mv-target-date">۱ <time datetime="{{ $target->end_date->format('Y-m-d') }}" data-jalali-date>{{ $target->end_date->format('Y-m-d') }}</time></div>
        <span class="mv-pill">{{ $target->remaining_days }} روز باقی‌مانده</span>
      </div>
      <span class="mv-target-chevron" aria-hidden="true">‹</span>
    </a>
  @endforeach
@endif
<style>
.mv-header{direction:rtl;display:flex;align-items:center;gap:12px;padding:8px 4px 20px;min-height:74px}
.mv-header-greeting{flex:1;min-width:0;text-align:right}
.mv-header .mv-title{font-size:21px;font-weight:800;line-height:1.6;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mv-header .mv-avatar{width:60px;height:60px;flex:none;border:0;color:#fff}
.mv-header .mv-icon-btn{width:42px;height:48px;flex:none}
.mv-summary{min-height:132px;padding:17px 8px;grid-template-columns:1fr 1fr;border-radius:25px}
.mv-summary-item{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;min-width:0}
.mv-summary-item+.mv-summary-item{border-right:1px solid #e1e4f0}
.mv-summary-icon{width:34px;height:34px;margin-bottom:1px}
.mv-summary .mv-metric{font-size:25px;font-weight:800;line-height:1.45}
.mv-summary .mv-muted{font-size:15px;font-weight:700}
.mv-target-chevron{font-size:30px;color:#18244c}
@media(max-width:380px){.mv-header .mv-title{font-size:18px}.mv-header .mv-avatar{width:52px;height:52px}.mv-summary .mv-muted{font-size:13px}}
</style>
@endsection
