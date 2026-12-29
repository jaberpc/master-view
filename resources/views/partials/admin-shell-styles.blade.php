<style>
/* Shared admin shell: single source of truth for typography, navigation and layout */
@font-face{font-family:'IranSans';src:url('/fonts/IRANSans-web.woff') format('woff');font-style:normal;font-weight:400;font-display:swap}
@font-face{font-family:'IranSans';src:url('/fonts/IranianSansBold.ttf') format('truetype');font-style:normal;font-weight:700;font-display:swap}
:root{font-family:'IranSans',Tahoma,Arial,sans-serif;font-size:14px;color:#172033}
*,*::before,*::after{box-sizing:border-box}
html,body{margin:0;min-height:100%;font-family:'IranSans',Tahoma,Arial,sans-serif!important;font-size:14px!important;line-height:1.75;color:#172033;background:#f4f6fa}
body *{font-family:inherit}
h1{font-size:23px!important;line-height:1.5!important;font-weight:700}
h2{font-size:17px!important;line-height:1.6!important;font-weight:700}
h3{font-size:15px!important;line-height:1.6!important;font-weight:700}
p,div,span,label,button,input,select,textarea,table,th,td,a{font-family:'IranSans',Tahoma,Arial,sans-serif}
label,th{font-size:12px!important;font-weight:700}
input,select,textarea{font-size:13px!important;line-height:1.7}button{font-size:13px;line-height:1.7}
.top{min-height:64px;background:#15243b!important;color:#fff!important;padding:14px 24px!important;display:flex!important;justify-content:space-between!important;align-items:center!important;gap:12px}
.top strong{font-size:17px!important}.top-account{display:flex;align-items:center;gap:12px}.top-user{font-size:12px;color:#cbd5e1}.top-account form{margin:0}.top-logout{padding:7px 14px;min-width:64px}
.layout{display:flex!important;min-height:calc(100vh - 64px)}
.sidebar{position:sticky!important;top:0!important;align-self:flex-start!important;width:252px!important;min-width:252px!important;max-width:252px!important;flex:0 0 252px!important;height:calc(100vh - 64px)!important;overflow-y:auto!important;overflow-x:hidden!important;background:#fff!important;border-left:1px solid #e2e8f0!important;padding:18px 12px!important}
.sidebar .brand,.sidebar .brand-title{font-size:15px!important;font-weight:700!important;padding:8px 12px 18px!important;color:#172033}
.sidebar .nav{display:block!important;width:100%!important}
.sidebar .nav a,.sidebar .nav .disabled{display:flex!important;align-items:center!important;justify-content:flex-start!important;gap:8px!important;width:100%!important;min-height:42px!important;padding:9px 12px!important;margin:3px 0!important;border:0!important;border-radius:8px!important;text-decoration:none!important;font-size:13px!important;font-weight:400!important;line-height:1.7!important;white-space:normal!important}
.sidebar .nav a{color:#334155!important}.sidebar .nav a:hover,.sidebar .nav a.active{background:#eaf0ff!important;color:#1d4ed8!important}
.sidebar .nav-label{display:block!important;width:100%!important;margin:17px 0 6px!important;padding:0 12px!important;color:#94a3b8!important;font-size:11px!important;font-weight:700!important;line-height:1.8!important}
.sidebar .nav .disabled{color:#94a3b8!important;cursor:not-allowed!important}.sidebar .nav .soon{font-size:10px!important;color:#94a3b8!important;margin-right:auto}
.main{flex:1 1 auto!important;min-width:0!important}.wrap{width:100%;max-width:1280px!important;margin:24px auto!important;padding:0 22px!important}
.card{border-radius:12px!important}
/* Button system: every admin action uses .btn + one variant (+ optional size) */
.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:40px;padding:0 16px;border:1px solid transparent;border-radius:8px;background:#1d4ed8;color:#fff;font:inherit;font-size:13px;font-weight:700;line-height:1;cursor:pointer;text-decoration:none;white-space:nowrap;transition:background .15s,border-color .15s,color .15s,box-shadow .15s}
.btn:hover{background:#1e40af}
.btn:focus-visible{outline:none;box-shadow:0 0 0 3px rgba(29,78,216,.25)}
.btn:disabled{opacity:.5;cursor:not-allowed}
.btn-primary-soft{background:#eaf0ff;color:#1d4ed8;border-color:#c7d6ff}.btn-primary-soft:hover{background:#dbe6ff}
.btn-secondary{background:#fff;color:#475569;border-color:#cbd5e1}.btn-secondary:hover{background:#f8fafc;border-color:#94a3b8}
.btn-ghost{background:transparent;color:#1d4ed8}.btn-ghost:hover{background:#eaf0ff}
.btn-danger{background:#b91c1c;color:#fff}.btn-danger:hover{background:#991b1b}
.btn-danger-soft{background:#fef2f2;color:#b91c1c;border-color:#fecaca}.btn-danger-soft:hover{background:#fee2e2}
.btn-success-soft{background:#ecfdf5;color:#15803d;border-color:#bbf7d0}.btn-success-soft:hover{background:#d1fae5}
.btn-sm{height:32px;padding:0 12px;font-size:12px}
.btn-lg{height:46px;padding:0 22px;font-size:14px}
.btn.top-logout{background:rgba(255,255,255,.08);color:#f8fafc;border-color:rgba(255,255,255,.28)}
.btn.top-logout:hover{background:rgba(255,255,255,.18)}
.input-inline{width:auto;min-width:170px;max-width:100%;padding:6px 9px}
table{font-size:13px!important}th,td{line-height:1.8!important}
.muted,.small{line-height:1.8!important}
@media(max-width:850px){.layout{display:block!important}.sidebar{position:relative!important;top:auto!important;width:100%!important;min-width:0!important;max-width:none!important;height:auto!important;max-height:300px!important;overflow-y:auto!important;border-left:0!important;border-bottom:1px solid #e2e8f0!important}.sidebar .nav{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:2px!important}.sidebar .nav-label{grid-column:1/-1!important}.wrap{margin:16px auto!important;padding:0 14px!important}}
@media(max-width:520px){.top{padding:12px 14px!important;flex-wrap:wrap}.top strong{font-size:15px!important}.sidebar .nav{grid-template-columns:1fr!important}}
</style>