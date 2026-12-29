<header class="top">
<strong>رصد فروش تارگت محصولات</strong>
<div class="top-account">
<span class="top-user">{{ auth()->user()->name }}</span>
<form method="post" action="{{ route('logout') }}">@csrf<button type="submit" class="btn btn-secondary top-logout">خروج</button></form>
</div>
</header>