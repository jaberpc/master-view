@extends('visitor.layout')
@section('title','خانه')
@section('content')
<header class="top"><a class="av" href="{{ route('visitor.profile') }}" aria-label="پروفایل">@include('visitor.icon',['name'=>'user','size'=>30])</a><h1>سلام {{ $visitor->first_name }} {{ $visitor->last_name }} 👋</h1><a class="bell" href="{{ route('visitor.notifications') }}" aria-label="اعلان‌ها">@include('visitor.icon',['name'=>'bell','size'=>28])<i></i></a></header>
<section class="card two"><div><span class="g">@include('visitor.icon',['name'=>'gift','size'=>34])</span><span class="big g">{{ number_format($reward['amount']) }} <small>تومان</small></span><span class="m">میزان پاداش</span></div><div><span class="b">@include('visitor.icon',['name'=>'cal','size'=>34])</span><span class="big">{{ $targetCount }}</span><span class="m">تارگت فعال</span></div></section>
<h2 class="sec"><span class="b">@include('visitor.icon',['name'=>'target','size'=>30])</span>تارگت‌های فعال</h2>
@forelse($targets as $target)
@php($c = ['', 'blue', 'orange'][$loop->index % 3])
<a class="card tg" href="{{ route('visitor.targets.show',$target) }}">
<div class="info"><b>{{ $target->title }}</b><div class="date m">@include('visitor.icon',['name'=>'cal','size'=>20])<span>@include('visitor.date',['date'=>$target->start_date,'format'=>'d']) تا @include('visitor.date',['date'=>$target->end_date,'format'=>'d MMMM y'])</span></div><span class="pill {{ $c }}">{{ (int) $target->remaining_days }} روز باقی‌مانده</span></div>
@include('visitor.ring',['value'=>$target->progress_percent,'class'=>$c])
@include('visitor.icon',['name'=>'left','size'=>20])
</a>
@empty
<section class="card mv-empty"><strong>در حال حاضر تارگت فعالی ندارید</strong></section>
@endforelse
@endsection
