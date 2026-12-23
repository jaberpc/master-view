<!doctype html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#eef0ff"><title>@yield('title','پنل ویزیتور') | ماستر ویو</title>@vite(['resources/css/app.css'])
<style>
.mv-shell{padding:18px 14px 112px;overflow:visible}svg{display:block}
.top{display:flex;flex-direction:row;justify-content:space-between;align-items:center;text-align:right;min-height:64px;margin-bottom:12px}
.top h1{margin:0;font-size:20px;font-weight:700;display:flex;gap:8px;justify-content:flex-start;align-items:center;flex:1}
.av{width:52px;height:52px;border-radius:50%;background:linear-gradient(145deg,#2c55d4,#152a93);color:#fff;display:grid;place-items:center}.av svg{fill:currentColor}
.bell{position:relative;justify-self:center}.bell i{position:absolute;top:-3px;right:-3px;width:11px;height:11px;border-radius:50%;background:#f01d2f}
.card{background:#fbfbff;border-radius:22px;padding:16px;margin-bottom:14px;box-shadow:0 6px 18px rgba(49,56,126,.10)}
.two{display:grid;grid-template-columns:1fr 1fr;text-align:center}.two>div{display:flex;flex-direction:column;align-items:center;gap:4px}.two>div+div{border-right:1px solid #dfe2f0}
.big{font-size:23px;font-weight:700}.g{color:#0b7a22}.b{color:#2a45e0}.o{color:#e8780a}.m{color:#59617f;font-size:14px}
.sec{display:flex;align-items:center;gap:8px;font-size:19px;font-weight:700;margin:18px 4px 12px}
.tg{display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:136px}
.tg .info{flex:1}.tg .info b{font-size:17px}.date{display:flex;align-items:center;gap:6px;margin:6px 0}
.pill{display:inline-block;border-radius:14px;padding:3px 14px;font-size:13px;font-weight:700;background:#e2f7e6;color:#0b7a22}.pill.blue{background:#e3e9ff;color:#1b2fc4}.pill.orange{background:#fff0df;color:#c35a00}
.ring{position:relative;width:96px;height:96px;flex:none;--c:#22b14c;border:0 !important;outline:0 !important;box-shadow:none !important}.ring.blue{--c:#1f62f0}.ring.orange{--c:#fb920b}
.ring svg{width:100%;transform:rotate(-90deg);border:0 !important;outline:0 !important;box-shadow:none !important}.ring circle{fill:none;stroke:#dfe1ee;stroke-width:4.5}.ring circle.v{stroke:var(--c);stroke-linecap:round}
.ring b{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:19px}.ring small{font-size:12px;color:#59617f}
.amt{display:flex;gap:10px;margin:10px 0;font-size:13px}.amt strong{display:block}
.seg{display:flex;background:#fff;border:1px solid #dde0f0;border-radius:24px;margin-bottom:14px}.seg>*{flex:1;text-align:center;padding:10px;border-radius:24px;font-weight:700;color:#3b4266}.seg .on{background:linear-gradient(100deg,#3568ec,#1d35b8);color:#fff}
.row{display:flex;align-items:center;gap:12px;padding:14px 2px;border-bottom:1px solid #e6e8f4;font-weight:700;font-size:14px}.row:last-child{border:0}.row .end{margin-right:auto;font-weight:400}
.mv-nav{direction:rtl}.mv-nav a{font-size:13px;font-weight:700}.mv-nav a.active svg{fill:currentColor}
.mv-nav a.active[href$="reports"] svg{stroke-width:3.5}
</style></head>
<body><main class="mv-shell">
@yield('content')
</main>
<nav class="mv-nav" aria-label="ناوبری اصلی">
<a href="{{ route('visitor.home') }}" class="{{ request()->routeIs('visitor.home','visitor.targets.show') ? 'active' : '' }}"><span class="nav-icon">@include('visitor.icon',['name'=>'home','size'=>24])</span>
<span>خانه</span></a>
<a href="{{ route('visitor.reports') }}" class="{{ request()->routeIs('visitor.reports') ? 'active' : '' }}"><span class="nav-icon">@include('visitor.icon',['name'=>'reports','size'=>24])</span>
<span>گزارش‌ها</span></a>
<a href="{{ route('visitor.profile') }}" class="{{ request()->routeIs('visitor.profile') ? 'active' : '' }}"><span class="nav-icon">@include('visitor.icon',['name'=>'user','size'=>24])</span>
<span>پروفایل</span></a>
</nav>
<script>
(function(){const w=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT,{acceptNode:n=>n.parentNode.closest('script,style')?2:1});let n;while(n=w.nextNode())n.nodeValue=n.nodeValue.replace(/[0-9]/g,d=>'۰۱۲۳۴۵۶۷۸۹'[d]).replace(/(?<=[۰-۹]),(?=[۰-۹])/g,'٬');})();
</script>
</body></html>