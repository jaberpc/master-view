@extends('visitor.layout')
@section('title','خانه')
@section('content')
<style>
.tc{display:block;padding:10px 12px;margin-bottom:10px}.tc.done{background:#f3fcf4;border:1.5px solid #a5d9ae}
.tc-head{display:flex;justify-content:space-between;align-items:baseline;gap:8px}.tc-head b{font-size:16px}.tc-head img{max-height:24px;max-width:70px;object-fit:contain}
.tc-body{display:flex;align-items:center;gap:8px;margin:6px 0}
.tc-side{width:82px;flex:none;text-align:center}.tc-side img{max-width:100%;max-height:48px;object-fit:contain;margin:auto}
.tc-info{flex:1;font-size:12px;color:#3b4266;border-inline:1px solid #e3e6f3;padding:0 8px}.tc-info div{display:flex;align-items:center;gap:5px;margin:5px 0}
.tc-progress{width:66px;flex:none;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px}.tc-brand-name{display:block;max-width:90px;font-size:10px;line-height:1.2;text-align:center;direction:ltr;white-space:normal;overflow-wrap:anywhere;color:#263b68}.tc .ring{width:66px;height:66px}.tc .ring b{font-size:15px}
.stamp{display:flex;align-items:center;justify-content:center;width:74px;height:74px;margin:auto;box-sizing:border-box;border-radius:50%;transform:rotate(-12deg);border:4px double #118a2b;outline:1.5px dashed #118a2b;outline-offset:2px;color:#118a2b;font-weight:700;font-size:13px;line-height:1.5;text-align:center;padding:4px}
.tc .pill{display:flex;align-items:center;gap:6px;justify-content:center;font-size:12px;padding:4px 10px}
.upd{display:flex;align-items:center;gap:10px;background:#e3e8ff;border-radius:18px;padding:10px 14px;font-size:13px}
.two .big{white-space:nowrap;font-size:19px}.big small{font-size:11px}
</style>
@if(session('success'))<div class="card" role="status" style="border:1px solid #bbf7d0;color:#166534">{{ session('success') }}</div>@endif
@if(session('warning'))<div class="card" role="alert" style="border:1px solid #fed7aa;color:#9a3412">{{ session('warning') }}</div>@endif
<header class="top"><h1>سلام {{ $visitor->first_name }} {{ $visitor->last_name }} 👋</h1><a class="bell" href="{{ route('visitor.notifications') }}" aria-label="اعلان‌ها">@include('visitor.icon',['name'=>'bell','size'=>28])<i></i></a></header>
<section class="card two"><div><span class="g">@include('visitor.icon',['name'=>'gift','size'=>30])</span><span class="big g">{{ number_format($reward['amount']) }} <small>تومان</small></span><span class="m">میزان پاداش</span></div><div><span class="b">@include('visitor.icon',['name'=>'cal','size'=>30])</span><span class="big">{{ $targetCount }}</span><span class="m">تارگت فعال</span></div></section>
<h2 class="sec"><span class="b">@include('visitor.icon',['name'=>'target','size'=>30])</span>تارگت‌های فعال</h2>
@forelse($generalTargets as $target)
<section class="card tc {{ $target->reward_earned ? 'done' : '' }}">
@include('visitor.target-card',['target'=>$target,'brand'=>$target->brand])
@if($target->reward_earned)<div class="pill">@include('visitor.icon',['name'=>'gift','size'=>18])پاداش محقق شده: {{ number_format($target->reward_amount) }} تومان</div>
@else<div class="pill blue">@include('visitor.icon',['name'=>'cal','size'=>18]){{ (int) $target->remaining_days }} روز باقی‌مانده</div>@endif
</section>
@empty
<section class="card mv-empty"><strong>در حال حاضر تارگت فعالی ندارید</strong></section>
@endforelse
@if($expiredGeneralTargets->isNotEmpty())
<h2 class="sec">سوابق تارگت‌های پایان‌یافته</h2>
@foreach($expiredGeneralTargets as $target)
<section class="card tc {{ $target->reward_earned ? 'done' : '' }}">
@include('visitor.target-card',['target'=>$target,'brand'=>$target->brand])
<div class="pill">@include('visitor.icon',['name'=>'cal','size'=>18])مهلت این تارگت به پایان رسیده است</div>
@if($target->reward_earned)<div class="pill">@include('visitor.icon',['name'=>'gift','size'=>18])پاداش محقق‌شده: {{ number_format($target->reward_amount) }} تومان</div>
@else<div class="pill">پاداش این تارگت محقق نشده است</div>@endif
</section>
@endforeach
@endif
@if($targets->isNotEmpty())
<h2 class="sec">تارگت‌های محصولی</h2>
@foreach($targets as $target)
<a class="card tc {{ $target->target_quantity > 0 && $target->achieved_quantity >= $target->target_quantity ? 'done' : '' }}" href="{{ route('visitor.targets.show',$target) }}">
@include('visitor.target-card',['target'=>$target,'brand'=>$target->product?->brand])
@if($target->reward_earned && $target->reward_amount > 0)<div class="pill">@include('visitor.icon',['name'=>'gift','size'=>18])پاداش محقق‌شده: {{ number_format($target->reward_amount) }} تومان</div>@endif
<div class="pill blue">@include('visitor.icon',['name'=>'cal','size'=>18]){{ (int) $target->remaining_days }} روز باقی‌مانده</div>
</a>
@endforeach
@endif
@if($generalTargets->isNotEmpty())
<div class="upd">@include('visitor.icon',['name'=>'cal','size'=>22])<div><b>آخرین بروزرسانی فروش</b><div class="m">{{ $generalTargets->max('last_sales_imported_at')?->locale('fa')->diffForHumans() ?? 'هنوز بارگذاری نشده' }}</div></div></div>
@endif
@endsection
