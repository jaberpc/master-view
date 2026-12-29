<a class="{{ $active === 'dashboard' ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">▦ داشبورد</a>
<div class="nav-label">اطلاعات پایه</div>
<a class="{{ $active === 'products' ? 'active' : '' }}" href="{{ route('products.index') }}">▣ محصولات</a>
<a class="{{ $active === 'distribution-companies' ? 'active' : '' }}" href="{{ route('distribution-companies.index') }}">▤ شرکت‌های پخش</a>
<a class="{{ $active === 'brands' ? 'active' : '' }}" href="{{ route('brands.index') }}">◇ مدیریت برندها</a>
<a class="{{ $active === 'provinces' ? 'active' : '' }}" href="{{ route('provinces.index') }}">⌖ مدیریت استان‌ها</a>
<a class="{{ $active === 'visitors' ? 'active' : '' }}" href="{{ route('visitors.index') }}">♙ مدیریت ویزیتورها</a>
<span class="disabled">♙ کاربران و دسترسی‌ها <small class="soon">در آینده</small></span>
<div class="nav-label">مدیریت فروش</div>
<a class="{{ $active === 'general-targets' ? 'active' : '' }}" href="{{ route('general-targets.index') }}">◎ تارگت</a>
<a class="{{ $active === 'product-targets' ? 'active' : '' }}" href="{{ route('product-targets.index') }}#targets-list" style="margin-right:18px;padding-top:8px;padding-bottom:8px;font-size:12px">↳ بارگذاری و بروزرسانی فروش</a>
<div class="nav-label">تنظیمات</div>
<a class="{{ $active === 'sms-settings' ? 'active' : '' }}" href="{{ route('sms-settings.index') }}">✉ تنظیمات سامانه پیامک</a>
<a class="{{ $active === 'visitor-auth-settings' ? 'active' : '' }}" href="{{ route('visitor-auth-settings.edit') }}">♙ رمز پیش‌فرض و ورود ویزیتورها</a>
<span class="disabled">⚙ تنظیمات سامانه <small class="soon">در آینده</small></span>
