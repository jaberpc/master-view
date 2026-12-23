@extends('visitor.layout')
@section('title','گزارش‌ها')
@section('content')
<header class="mv-header"><div style="flex:1;text-align:center"><h1 class="mv-title">گزارش‌ها ▥</h1></div></header>
<section class="mv-card">
  <div style="display:flex;gap:5px;background:#f0f2fb;padding:4px;border-radius:22px">
    @foreach(['month'=>'ماهانه','season'=>'فصلی','year'=>'سالانه'] as $key=>$label)
      <a href="{{ route('visitor.reports',['period'=>$key]) }}" style="flex:1;text-align:center;padding:9px 4px;border-radius:20px;font-size:12px;font-weight:700;{{ $period===$key?'background:linear-gradient(100deg,#3568ec,#1d3cbd);color:#fff;box-shadow:0 3px 8px #2848b633':'color:#5d6682' }}">{{ $label }}</a>
    @endforeach
  </div>
  <div style="text-align:center;padding:18px 0 13px"><div class="mv-muted">میزان پاداش تعریف‌شده</div><div class="mv-metric mv-green" style="font-size:25px">{{ number_format($visitor->generalTargets()->where('status','active')->sum('reward_amount')) }}</div><div class="mv-muted">تومان</div></div>
  <div class="mv-stat-grid">
    <div class="mv-stat"><span class="mv-blue">◎</span><strong>{{ number_format($targets->count()) }}</strong><span class="mv-muted">تعداد تارگت</span></div>
    <div class="mv-stat"><span style="color:#20aa53">✓</span><strong>{{ number_format($targets->where('progress_percent',100)->count()) }}</strong><span class="mv-muted">تارگت تکمیل‌شده</span></div>
  </div>
</section>
<section class="mv-card">
  <div class="mv-chart-title">عملکرد تارگت‌ها</div>
  @php
    $completed = $targets->where('progress_percent',100)->count();
    $running = $targets->filter(fn($t)=>$t->progress_percent>0 && $t->progress_percent<100)->count();
    $pending = max(0,$targets->count()-$completed-$running);
    $all = max(1,$targets->count());
    $a = $completed/$all*100; $b = $running/$all*100;
  @endphp
  <div style="display:flex;align-items:center;gap:20px">
    <div style="width:142px;height:142px;flex:none;border-radius:50%;background:conic-gradient(#20b45a 0 {{ $a }}%,#2865e9 {{ $a }}% {{ $a+$b }}%,#f39a12 {{ $a+$b }}% 100%);display:grid;place-items:center;position:relative">
      <div style="width:91px;height:91px;border-radius:50%;background:#fff;display:grid;place-items:center;text-align:center;font-size:19px;font-weight:700">{{ number_format($targets->count()) }}<small style="display:block;font-size:11px;color:#68718c;font-weight:400">تارگت</small></div>
    </div>
    <div style="flex:1;display:grid;gap:13px;font-size:12px">
      <div><span style="color:#20b45a">●</span> تکمیل‌شده ({{ $completed }})</div>
      <div><span style="color:#2865e9">●</span> در حال اجرا ({{ $running }})</div>
      <div><span style="color:#f39a12">●</span> باقی‌مانده ({{ $pending }})</div>
    </div>
  </div>
</section>
<section class="mv-card">
  <div class="mv-chart-title">روند فروش در بازه انتخابی</div>
  @if($daily->isEmpty())
    <div class="mv-empty">داده‌ای برای این بازه ثبت نشده است.</div>
  @else
    @php($max = max(1,(float)$daily->max('quantity')))
    <div style="display:flex;align-items:flex-end;gap:7px;height:160px;padding:12px 4px 0;border-bottom:1px solid #e5e8f2">
    @foreach($daily as $point)
      <div style="flex:1;min-width:0;height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:7px">
        <div style="width:100%;max-width:28px;height:{{ max(5,($point['quantity']/$max)*105) }}px;background:linear-gradient(180deg,#3270f4,#1e43c2);border-radius:8px 8px 2px 2px"></div>
        <span class="mv-muted" style="font-size:9px"><time datetime="{{ $point['date'] }}" data-jalali-date>{{ $point['date'] }}</time></span>
      </div>
    @endforeach
    </div>
  @endif
  <div style="text-align:center;margin-top:14px"><div class="mv-muted">مجموع فروش ثبت‌شده</div><div class="mv-metric mv-blue">{{ number_format($totalSales,3) }} <small style="font-size:12px">کارتن</small></div></div>
</section>
<div class="mv-section-title">جزئیات تارگت‌ها</div>
@forelse($targets as $target)
<a class="mv-card" href="{{ route('visitor.targets.show',$target) }}" style="display:block">
  <div class="mv-progress-head"><strong>{{ $target->title }}</strong><b class="mv-blue">{{ $target->progress_percent }}٪</b></div>
  <div style="height:8px;background:#e8eaf3;border-radius:20px;margin:12px 0;overflow:hidden"><div style="height:100%;width:{{ $target->progress_percent }}%;background:#285ee5;border-radius:20px"></div></div>
  <div class="mv-muted">فروش {{ number_format($target->achieved_quantity,3) }} از {{ number_format($target->target_quantity,3) }} کارتن</div>
</a>
@empty<section class="mv-card mv-empty">هنوز تارگتی برای نمایش وجود ندارد.</section>@endforelse
@endsection