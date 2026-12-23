@extends('visitor.layout')
@section('title','خانه')
@section('content')
<header class="mv-header">
  <a class="mv-avatar" href="{{ route('visitor.profile') }}" aria-label="پروفایل">●</a>
  <div style="flex:1"><h1 class="mv-title">سلام {{ $visitor->first_name }} {{ $visitor->last_name }} 👋</h1></div>
  <a class="mv-icon-btn" href="{{ route('visitor.notifications') }}" aria-label="اعلان‌ها">♧<i class="mv-dot"></i></a>
</header>
<section class="mv-card mv-summary">
  <div><div class="mv-green" style="font-size:28px">♔</div><div class="mv-metric mv-green">{{ number_format($reward['amount']) }}</div><div class="mv-muted">میزان پاداش (تومان)</div></div>
  <div><div class="mv-blue" style="font-size:27px">▦</div><div class="mv-metric">{{ number_format($targetCount) }}</div><div class="mv-muted">تارگت فعال</div></div>
</section>
<div class="mv-section-title"><span>تارگت‌های فعال</span><span class="mv-blue" style="font-size:26px">◎</span></div>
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
      <span style="font-size:27px;color:#10172f">‹</span>
    </a>
  @endforeach
@endif
@endsection