@extends('visitor.layout')
@section('title','خانه')
@section('content')
<header class="top"><h1>سلام {{ $visitor->first_name }} {{ $visitor->last_name }} 👋</h1><a class="bell" href="{{ route('visitor.notifications') }}" aria-label="اعلان‌ها">@include('visitor.icon',['name'=>'bell','size'=>28])<i></i></a></header>
<section class="card two"><div><span class="g">@include('visitor.icon',['name'=>'gift','size'=>34])</span><span class="big g">{{ number_format($reward['amount']) }} <small>تومان</small></span><span class="m">میزان پاداش</span></div><div><span class="b">@include('visitor.icon',['name'=>'cal','size'=>34])</span><span class="big">{{ $targetCount }}</span><span class="m">تارگت فعال</span></div></section>
<h2 class="sec"><span class="b">@include('visitor.icon',['name'=>'target','size'=>30])</span>تارگت‌های فعال</h2>
@forelse($generalTargets as $target)
@php($c = ['', 'blue', 'orange'][$loop->index % 3])
<section class="card tg">
<div class="info">
<b>{{ $target->title }}</b>
@if($target->brand)<div class="m" style="font-size:12px;margin-top:3px">برند: {{ $target->brand->name }}</div>@endif
<div class="date m">@include('visitor.icon',['name'=>'cal','size'=>20])<span>@include('visitor.date',['date'=>$target->start_date,'format'=>'d']) تا @include('visitor.date',['date'=>$target->end_date,'format'=>'d MMMM y'])</span></div>
<div class="m">تحقق: {{ number_format($target->achieved_quantity, 0) }} از {{ number_format($target->target_quantity, 0) }} کارتن</div>
<span class="pill {{ $c }}">{{ (int) $target->remaining_days }} روز باقی‌مانده</span>
<div class="m" style="font-size:11px;margin-top:5px">آخرین بروزرسانی فروش: {{ $target->last_sales_imported_at?->diffForHumans() ?? 'هنوز بارگذاری نشده' }}</div>\n@if($target->reward_earned)<div class="g" style="font-size:13px;font-weight:700;margin-top:5px">پاداش محقق شد: {{ number_format($target->reward_amount) }} تومان</div>@endif
</div>
@include('visitor.ring',['value'=>$target->progress_percent,'class'=>$c])
</section>
@empty
<section class="card mv-empty"><strong>در حال حاضر تارگت فعالی ندارید</strong></section>
@endforelse
@if($targets->isNotEmpty())
<h2 class="sec">تارگت‌های محصولی</h2>
@foreach($targets as $target)
@php($c = ['', 'blue', 'orange'][$loop->index % 3])
<a class="card tg" href="{{ route('visitor.targets.show',$target) }}">
<div class="info"><b>{{ $target->title }}</b><div class="date m">@include('visitor.icon',['name'=>'cal','size'=>20])<span>@include('visitor.date',['date'=>$target->start_date,'format'=>'d']) تا @include('visitor.date',['date'=>$target->end_date,'format'=>'d MMMM y'])</span></div><span class="pill {{ $c }}">{{ (int) $target->remaining_days }} روز باقی‌مانده</span></div>
@include('visitor.ring',['value'=>$target->progress_percent,'class'=>$c])
@include('visitor.icon',['name'=>'left','size'=>20])
</a>
@endforeach
@endif
@endsection
