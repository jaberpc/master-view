@php
$pct = $target->target_quantity > 0 ? (int) floor($target->achieved_quantity / $target->target_quantity * 100) : 0;
$done = $target->target_quantity > 0 && $target->achieved_quantity >= $target->target_quantity;
$color = $done ? '' : 'blue';
@endphp
<div class="tc-head"><b>{{ $target->title }}</b></div>
<div class="tc-body">
<div class="tc-side" style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px">
@if($done)<span class="stamp">تارگت زده شد</span>@elseif($brand?->logo_path)<img src="{{ asset($brand->logo_path) }}" alt="{{ $brand->english_name ?: $brand->name }}">@endif
@if($brand)<strong style="display:block;max-width:82px;font-size:10px;line-height:1.4;text-align:center;direction:rtl;overflow-wrap:anywhere">{{ $brand->persian_name ?: ($brand->english_name ?: $brand->name) }}</strong>@endif
</div>
<div class="tc-info"><div>@include('visitor.icon',['name'=>'cal','size'=>18])<span>@include('visitor.date',['date'=>$target->start_date,'format'=>'d MMMM']) تا @include('visitor.date',['date'=>$target->end_date,'format'=>'d MMMM'])</span></div><div>@include('visitor.icon',['name'=>'box','size'=>18])<span>نوع تارگت: {{ ($target->target_type ?? null) === 'coverage' ? 'پوشش مشتری' : (($target->target_type ?? null) === 'carton' ? 'کارتن' : ($target->target_type ?? 'محصولی')) }}</span></div><div>@include('visitor.icon',['name'=>'target','size'=>18])<span>تحقق: {{ number_format($target->achieved_quantity) }} از {{ number_format($target->target_quantity) }} {{ ($target->target_type ?? 'carton') === 'coverage' ? 'مشتری' : 'کارتن' }}</span></div></div>
<div class="ring {{ $color }}"><svg viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="17"/>@if($pct > 0)<circle class="v" cx="20" cy="20" r="17" pathLength="100" stroke-dasharray="{{ min(100,$pct) }} 100"/>@endif</svg><b>{{ $pct }}٪</b></div>
</div>
