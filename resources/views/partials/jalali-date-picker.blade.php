<style>
.jalali-picker{position:relative;min-width:0}
.jalali-picker-input{width:100%;min-height:42px;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#172033;font:inherit;direction:ltr;text-align:right;cursor:pointer}
.jalali-picker-pop{position:absolute;z-index:1000;top:calc(100% + 6px);right:0;width: min(320px, calc(100vw - 32px));padding:12px;background:#fff;border:1px solid #dbe3ee;border-radius:12px;box-shadow:0 12px 32px #0f172a24;direction:rtl}
.jalali-picker-head{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px}
.jalali-picker-head button,.jalali-picker-day{border:0;border-radius:7px;background:#f1f5f9;color:#172033;min-height:34px;padding:5px 9px;font:inherit;cursor:pointer}
.jalali-picker-head strong{font-size:13px}
.jalali-picker-grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px;text-align:center}
.jalali-picker-week{font-size:11px;color:#64748b;padding:5px 0}
.jalali-picker-day{background:transparent;padding:5px 0}
.jalali-picker-day:hover{background:#eaf0ff}
.jalali-picker-day.selected{background:#1d4ed8;color:#fff}
.jalali-picker-day:disabled{opacity:.25;cursor:not-allowed}
.jalali-picker-foot{display:flex;justify-content:space-between;margin-top:10px}
.jalali-picker-foot button{border:0;background:transparent;color:#1d4ed8;font:inherit;cursor:pointer}
[data-jalali-date],[data-jalali-datetime]{direction:ltr;unicode-bidi:embed}
</style>
<script>
(function(){
 if(window.__masterJalaliPicker)return;window.__masterJalaliPicker=true;
 const fmt=new Intl.DateTimeFormat('en-u-ca-persian',{year:'numeric',month:'numeric',day:'numeric',timeZone:'Asia/Tehran'});
 const monthFmt=new Intl.DateTimeFormat('fa-IR-u-ca-persian',{month:'long',timeZone:'Asia/Tehran'});
 const week=['ش','ی','د','س','چ','پ','ج'];
 const parts=d=>Object.fromEntries(fmt.formatToParts(d).map(x=>[x.type,Number(x.value)]));
 const iso=d=>[d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');
 const parseIso=s=>{const m=String(s||'').match(/^(\d{4})-(\d{2})-(\d{2})$/);return m?new Date(Date.UTC(+m[1],+m[2]-1,+m[3],12)):null};
 const jalali=d=>{const p=parts(d);return {y:p.year,m:p.month,d:p.day}};
 function fromJalali(y,m,d){
  const start=Date.UTC(y+621,2,19,12);
  for(let i=-25;i<370;i++){const g=new Date(start+i*86400000),p=jalali(g);if(p.y===y&&p.m===m&&p.d===d)return g;}
  throw new Error('تاریخ شمسی معتبر نیست.');
 }
 function monthDays(y,m){let n=0;for(let d=1;d<=31;d++){try{fromJalali(y,m,d);n=d}catch(e){break}}return n}
 const digits=s=>String(s).replace(/[۰-۹]/g,x=>'۰۱۲۳۴۵۶۷۸۹'.indexOf(x)).replace(/[٠-٩]/g,x=>'٠١٢٣٤٥٦٧٨٩'.indexOf(x));
 function init(input){
  if(input.dataset.jalaliReady)return;input.dataset.jalaliReady='1';
  const originalName=input.getAttribute('name'),initial=input.value;
  let hidden=input.dataset.gregorianTarget?input.form?.querySelector('[name="'+input.dataset.gregorianTarget+'"]'):input.parentElement.querySelector('[data-gregorian-value]');
  if(!hidden){hidden=document.createElement('input');hidden.type='hidden';hidden.name=originalName||input.dataset.fieldName||'';input.parentNode.insertBefore(hidden,input.nextSibling);}
  if(originalName){input.dataset.fieldName=originalName;input.removeAttribute('name');}
  if(!hidden.value)hidden.value=initial;
  input.type='text';input.readOnly=true;input.autocomplete='off';input.inputMode='none';input.placeholder=input.placeholder||'انتخاب تاریخ شمسی';
  input.classList.add('jalali-picker-input');
  if(initial){const d=parseIso(initial);if(d){const p=jalali(d);input.value=[p.y,String(p.m).padStart(2,'0'),String(p.d).padStart(2,'0')].join('/');}}
  const wrap=document.createElement('div');wrap.className='jalali-picker';input.parentNode.insertBefore(wrap,input);wrap.appendChild(input);
  const pop=document.createElement('div');pop.className='jalali-picker-pop';pop.hidden=true;wrap.appendChild(pop);
  let view=hidden.value?jalali(parseIso(hidden.value)):jalali(new Date());
  const min=input.dataset.min?parseIso(input.dataset.min):null,max=input.dataset.max?parseIso(input.dataset.max):null;
  function render(){
   const days=monthDays(view.y,view.m),first=fromJalali(view.y,view.m,1),offset=(first.getUTCDay()+1)%7;
   const title=monthFmt.format(first)+' '+view.y;
   pop.innerHTML='<div class="jalali-picker-head"><button type="button" data-prev aria-label="ماه قبل">‹</button><strong>'+title+'</strong><button type="button" data-next aria-label="ماه بعد">›</button></div><div class="jalali-picker-grid">'+week.map(x=>'<span class="jalali-picker-week">'+x+'</span>').join('')+Array(offset).fill('<span></span>').join('')+Array.from({length:days},(_,i)=>{const day=i+1,g=fromJalali(view.y,view.m,day),v=iso(g),sel=v===hidden.value,disabled=(min&&g<min)||(max&&g>max);return '<button type="button" class="jalali-picker-day '+(sel?'selected':'')+'" data-day="'+day+'" '+(disabled?'disabled':'')+'>'+day+'</button>'}).join('')+'</div><div class="jalali-picker-foot"><button type="button" data-today>امروز</button><button type="button" data-clear>پاک کردن</button></div>';
   pop.querySelector('[data-prev]').onclick=()=>{if(--view.m<1){view.m=12;view.y--;}render()};
   pop.querySelector('[data-next]').onclick=()=>{if(++view.m>12){view.m=1;view.y++;}render()};
   pop.querySelectorAll('[data-day]').forEach(b=>b.onclick=()=>choose(+b.dataset.day));
   pop.querySelector('[data-today]').onclick=()=>{const p=jalali(new Date());view=p;choose(p.d)};
   pop.querySelector('[data-clear]').onclick=()=>{hidden.value='';input.value='';pop.hidden=true;hidden.dispatchEvent(new Event('change',{bubbles:true}));};
  }
  function choose(day){const g=fromJalali(view.y,view.m,day),p=jalali(g);hidden.value=iso(g);input.value=[p.y,String(p.m).padStart(2,'0'),String(p.d).padStart(2,'0')].join('/');pop.hidden=true;hidden.dispatchEvent(new Event('change',{bubbles:true}));input.dispatchEvent(new Event('change',{bubbles:true}));}
  input.addEventListener('click',()=>{document.querySelectorAll('.jalali-picker-pop').forEach(x=>x.hidden=true);view=hidden.value?jalali(parseIso(hidden.value)):jalali(new Date());render();pop.hidden=false;});
  document.addEventListener('click',e=>{if(!wrap.contains(e.target))pop.hidden=true;});
 }
 document.querySelectorAll('input[type="date"],[data-jalali-picker],[data-jalali-input]').forEach(init);
 document.querySelectorAll('[data-jalali-datetime]').forEach(el=>{
  const instant=new Date(el.getAttribute('datetime')||'');
  if(Number.isNaN(instant.getTime()))return;
  const formatter=new Intl.DateTimeFormat('en-u-ca-persian',{
   year:'numeric',month:'2-digit',day:'2-digit',
   hour:'2-digit',minute:'2-digit',hourCycle:'h23',
   timeZone:'Asia/Tehran'
  });
  const p=Object.fromEntries(formatter.formatToParts(instant).map(x=>[x.type,x.value]));
  el.textContent=p.year+'/'+p.month+'/'+p.day+' '+p.hour+':'+p.minute;
 });
 document.querySelectorAll('[data-jalali-date]').forEach(el=>{
  const d=parseIso((el.getAttribute('datetime')||'').slice(0,10));
  if(!d)return;
  const p=jalali(d);
  el.textContent=[p.y,String(p.m).padStart(2,'0'),String(p.d).padStart(2,'0')].join('/');
 });
})();
</script>