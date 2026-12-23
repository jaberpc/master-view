<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>تارگت</title>
<style>
@font-face{font-family:'IranSans';src:url('/fonts/IRANSans-web.woff') format('woff');font-style:normal;font-weight:400;font-display:swap}
@font-face{font-family:'IranSans';src:url('/fonts/IranianSansBold.ttf') format('truetype');font-style:normal;font-weight:700;font-display:swap}
*{box-sizing:border-box}
body{margin:0;background:#f4f6fa;color:#172033;font-family:'IranSans',Tahoma,Arial,sans-serif;font-size:14px}
.top{background:#15243b;color:#fff;padding:18px 4%;display:flex;justify-content:space-between;align-items:center}
.top-account{display:flex;align-items:center;gap:12px}.top-user{font-size:12px;color:#cbd5e1}.top-account form{display:inline;margin:0}.top-logout{padding:8px 14px;min-width:64px}
.layout{display:flex;min-height:calc(100vh - 60px)}
.sidebar{position:sticky;top:0;align-self:flex-start;width:252px;flex:0 0 252px;height:calc(100vh - 60px);overflow-y:auto;background:#fff;border-left:1px solid #e2e8f0;padding:20px 14px}
.sidebar .brand{font-weight:700;padding:8px 12px 20px}
.sidebar .nav a,.sidebar .nav .disabled{display:flex;align-items:center;gap:6px;padding:11px 12px;margin:3px 0;border-radius:8px;text-decoration:none;line-height:1.7}
.sidebar .nav a{color:#334155}.sidebar .nav a:hover,.sidebar .nav a.active{background:#eaf0ff;color:#1d4ed8}
.sidebar .nav-label{display:block;font-size:11px;color:#94a3b8;margin:18px 12px 7px;font-weight:700}
.sidebar .nav .disabled{color:#94a3b8;cursor:not-allowed}.sidebar .nav .soon{font-size:10px;color:#94a3b8}
.main{flex:1;min-width:0}.wrap{max-width:1180px;margin:28px auto;padding:0 18px}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px;margin-bottom:18px}
.fields{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
label{display:block;font-size:12px;color:#475569;margin-bottom:6px}
input,select{width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:10px;background:#fff;font:inherit;color:#172033}
button,.btn{border:0;border-radius:8px;padding:10px 15px;background:#1d4ed8;color:#fff;font:inherit;cursor:pointer;text-decoration:none;display:inline-block}
button:hover,.btn:hover{filter:brightness(.96)}.secondary{background:#475569}
.success{background:#ecfdf5;color:#166534;padding:12px;border-radius:9px;margin-bottom:16px}
.errors{background:#fef2f2;color:#991b1b;padding:12px;border-radius:9px;margin-bottom:16px}
.muted,.small{color:#64748b;font-size:12px}.target{border:1px solid #e2e8f0;border-radius:10px;padding:16px;margin-top:12px}
.row{display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap}
.pill{border-radius:20px;padding:5px 10px;background:#fef3c7;color:#92400e;font-size:11px}
.pill.active{background:#dcfce7;color:#166534}.pill.inactive{background:#e2e8f0;color:#475569}
.filters{display:grid;grid-template-columns:minmax(220px,2fr) minmax(150px,1fr) minmax(150px,1fr) auto;gap:10px;align-items:end}
.filter-actions{display:flex;align-items:center;gap:8px;white-space:nowrap}
.target-actions{display:flex;direction:ltr;justify-content:flex-start;align-items:center;gap:8px;flex-wrap:wrap;margin-top:14px}
.target-actions form{margin:0}.target-actions button{min-width:120px}
.danger{background:#b91c1c}
.jalali-date{text-align:right;direction:ltr}
@media(max-width:850px){.layout{display:block}.sidebar{position:relative;width:100%;height:auto;max-height:42vh;overflow-y:auto;flex:auto;border-left:0;border-bottom:1px solid #e2e8f0}.fields,.filters{grid-template-columns:1fr}.wrap{margin:18px auto}}
@media(max-width:520px){.top{gap:10px;padding:14px 4%;flex-wrap:wrap}.top-account{gap:8px}.top-user{max-width:145px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}}
</style>
@include('partials.admin-shell-styles')</head>
<body>
@include('partials.top-header')
<div class="layout"><aside class="sidebar"><div class="brand">مدیریت سامانه</div><nav class="nav">@include('partials.sidebar-links', ['active' => 'general-targets'])</nav></aside>
<div class="main"><main class="wrap">
<div class="row" style="margin-bottom:18px"><div><h1 style="font-size:23px;margin:0 0 6px">تارگت</h1><div class="muted">تعریف تارگت عمومی کارتن برای ویزیتورهای شرکت پخش</div></div></div>
@if(session('success'))<div class="success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="errors">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<section class="card"><h2 style="margin-top:0;font-size:17px">تعریف تارگت جدید</h2>
<form method="post" action="{{ route('general-targets.store') }}">@csrf
<div class="fields">
<div><label>نام تارگت</label><input name="title" maxlength="180" required placeholder="مثلاً تارگت فروش زمستان"></div>
<div><label>شرکت پخش</label><select name="distribution_company_id" required><option value="">انتخاب شرکت پخش</option>@foreach($companies as $company)<option value="{{ $company->id }}">{{ $company->name }}</option>@endforeach</select></div>
<div><label>نوع تارگت</label><select name="target_type" required><option value="carton">کارتن</option></select></div>
<div><label>تاریخ شروع (شمسی)</label><input type="text" class="jalali-date" data-target="start_date" inputmode="numeric" placeholder="۱۴۰۵/۰۱/۰۱" required value="{{ old('start_date') ? old('start_date') : '' }}"></div>
<div><label>تاریخ پایان (شمسی)</label><input type="text" class="jalali-date" data-target="end_date" inputmode="numeric" placeholder="۱۴۰۵/۱۲/۲۹" required value="{{ old('end_date') ? old('end_date') : '' }}"></div>
<input type="hidden" name="start_date" id="start_date">
<input type="hidden" name="end_date" id="end_date">
<div><label>پاداش هر ویزیتور (تومان)</label><input type="number" name="reward_amount" min="0" step="1000" required value="{{ old('reward_amount', 0) }}" placeholder="مثلاً 5000000"></div>
<div style="align-self:end"><button type="submit">ایجاد تارگت و آماده‌سازی فایل</button></div>
</div>
</form><p class="small">پس از ایجاد، فایل اکسل ویزیتورهای فعال شرکت پخش تولید می‌شود. تا بارگذاری فایل تکمیل‌شده، هیچ تارگتی برای کاربران فعال نخواهد شد.</p></section>
<section class="card"><h2 style="margin-top:0;font-size:17px">جستجو و فیلتر تارگت‌ها</h2>
<form method="get" class="filters">@if(request()->boolean('trash'))<input type="hidden" name="trash" value="1">@endif<div><label>جستجو</label><input name="q" value="{{ request('q') }}" placeholder="نام تارگت یا شرکت پخش"></div>
<div><label>شرکت پخش</label><select name="distribution_company_id"><option value="">همه شرکت‌ها</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected(request('distribution_company_id') == $company->id)>{{ $company->name }}</option>@endforeach</select></div>
<div><label>وضعیت</label><select name="status"><option value="">همه وضعیت‌ها</option><option value="awaiting_file" @selected(request('status')==='awaiting_file')>منتظر فایل نهایی</option><option value="active" @selected(request('status')==='active')>فعال</option><option value="inactive" @selected(request('status')==='inactive')>غیرفعال</option></select></div>
<div class="filter-actions"><button type="submit">جستجو</button>@if(auth()->user()->isSystemAdmin())<a class="btn secondary" href="{{ route('general-targets.index', request()->boolean('trash') ? [] : ['trash' => 1]) }}">{{ request()->boolean('trash') ? 'بازگشت به تارگت‌ها' : 'زباله‌دان' }}</a>@endif</div></form>
@forelse($targets as $target)
<div class="target">
<div class="row"><div><strong>{{ $target->title }}</strong><div class="small">{{ $target->distributionCompany->name }} · نوع: کارتن · شروع: {{ $target->start_date?->format('Y/m/d') }} · پایان: {{ $target->end_date?->format('Y/m/d') }} · پاداش هر نفر: {{ number_format((float)$target->reward_amount, 0) }} تومان</div></div>
<span class="pill {{ $target->status==='active'?'active':($target->status==='inactive'?'inactive':'') }}">{{ $target->status==='awaiting_file'?'منتظر فایل نهایی':($target->status==='active'?'فعال':($target->status==='inactive'?'غیرفعال':'پیش‌نویس')) }}</span></div>
@if($target->trashed())
<div class="target-actions">
<form method="post" action="{{ route('general-targets.restore',$target->id) }}">@csrf<button type="submit">بازیابی تارگت</button></form>
<form method="post" action="{{ route('general-targets.force-destroy',$target->id) }}" onsubmit="return confirm('حذف دائمی و غیرقابل‌بازگشت این تارگت و تمام تخصیص‌ها و سوابق واردسازی آن انجام شود؟')">@csrf @method('DELETE')<button class="danger" type="submit">حذف کامل و دائمی</button></form>
</div>
@elseif($target->status==='awaiting_file')
<div class="row" style="margin-top:14px"><div class="small">تعداد ویزیتورهای فعال فعلی شرکت: {{ \App\Models\Visitor::where('distribution_company_id',$target->distribution_company_id)->where('is_active',true)->whereNull('deleted_at')->count() }}</div><a class="btn" href="{{ route('general-targets.template',$target) }}">دانلود فایل اکسل ویزیتورها</a></div>
<form method="post" enctype="multipart/form-data" action="{{ route('general-targets.final-file',$target) }}" style="margin-top:14px">@csrf<label>بارگذاری فایل اکسل نهایی تکمیل‌شده</label><div class="row"><input style="max-width:420px" type="file" name="file" accept=".xlsx,.csv" required><button type="submit">بررسی و فعال‌سازی تارگت</button></div><div class="small">فقط ویزیتورهای فعال همین شرکت و شناسه‌های موجود در فایل پذیرفته می‌شوند. تعداد کارتن باید بیشتر از صفر باشد.</div></form>
@else
<div class="small" style="margin-top:12px">تخصیص‌یافته به {{ $target->allocations->count() }} ویزیتور · مجموع هدف: {{ rtrim(rtrim(number_format((float)$target->allocations->sum('target_cartons'), 3, '.', ','), '0'), '.') }} کارتن · فایل نهایی: {{ $target->imports->last()?->original_filename ?? '—' }}</div>
@endif
@if(!$target->trashed())
<div class="target-actions">
@if(in_array($target->status, ['active','inactive'], true))
<form method="post" action="{{ route('general-targets.toggle-status',$target) }}" onsubmit="return confirm('وضعیت تارگت تغییر کند؟')">@csrf<button class="{{ $target->status==='active'?'secondary':'' }}" type="submit">{{ $target->status==='active'?'غیرفعال‌سازی':'فعال‌سازی' }}</button></form>
@endif
<form method="post" action="{{ route('general-targets.destroy',$target) }}" onsubmit="return confirm('تارگت به زباله‌دان منتقل شود؟ اطلاعات و تخصیص‌ها حفظ می‌شوند.')">@csrf @method('DELETE')<button class="danger" type="submit">انتقال به زباله‌دان</button></form>
</div>
@endif
</div>
@empty<div class="muted" style="padding:18px 0">تارگتی مطابق فیلترها پیدا نشد.</div>@endforelse
<div style="margin-top:16px">{{ $targets->links() }}</div>
</section></main></div></div>

<script>
(function(){
 const digits=s=>String(s||'').replace(/[۰-۹]/g,d=>'۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g,d=>'٠١٢٣٤٥٦٧٨٩'.indexOf(d));
 function jalaliToGregorian(jy,jm,jd){
  jy+=1595;
  let days=-355668+365*jy+Math.floor(jy/33)*8+Math.floor(((jy%33)+3)/4)+jd+(jm<7?(jm-1)*31:((jm-7)*30)+186);
  let gy=400*Math.floor(days/146097);days%=146097;
  if(days>36524){gy+=100*Math.floor(--days/36524);days%=36524;if(days>=365)days++;}
  gy+=4*Math.floor(days/1461);days%=1461;
  if(days>365){gy+=Math.floor((days-1)/365);days=(days-1)%365;}
  let gd=days+1;
  const leap=(gy%4===0&&gy%100!==0)||gy%400===0;
  const md=[0,31,leap?29:28,31,30,31,30,31,31,30,31,30,31];
  let gm=1;while(gm<=12&&gd>md[gm]){gd-=md[gm];gm++;}
  return [gy,gm,gd];
 }
 document.querySelectorAll('form').forEach(form=>{
  if(!form.querySelector('.jalali-date'))return;
  form.addEventListener('submit',e=>{
   for(const input of form.querySelectorAll('.jalali-date')){
    const raw=digits(input.value).trim().replace(/-/g,'/');
    const m=raw.match(/^(\\d{4})\\/(\\d{1,2})\\/(\\d{1,2})$/);
    if(!m){e.preventDefault();input.setCustomValidity('تاریخ را به شکل شمسی ۱۴۰۵/۰۱/۰۱ وارد کنید.');input.reportValidity();return;}
    input.setCustomValidity('');
    const jy=+m[1],jm=+m[2],jd=+m[3];
    const yearStart=jalaliToGregorian(jy,1,1),nextYearStart=jalaliToGregorian(jy+1,1,1);
    const yearDays=(Date.UTC(nextYearStart[0],nextYearStart[1]-1,nextYearStart[2])-Date.UTC(yearStart[0],yearStart[1]-1,yearStart[2]))/86400000;
    const maxDay=jm<=6?31:(jm<=11?30:(yearDays===366?30:29));
    if(jm<1||jm>12||jd<1||jd>maxDay){e.preventDefault();input.setCustomValidity('تاریخ شمسی معتبر نیست.');input.reportValidity();return;}
    const [gy,gm,gd]=jalaliToGregorian(jy,jm,jd);
    const hidden=form.querySelector('#'+input.dataset.target);
    hidden.value=gy+'-'+String(gm).padStart(2,'0')+'-'+String(gd).padStart(2,'0');
   }
  });
 });
})();
</script></body></html>