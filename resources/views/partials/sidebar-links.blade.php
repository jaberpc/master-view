<a class="{{ $active === 'dashboard' ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">▦ داشبورد</a>
<div class="nav-label">اطلاعات پایه</div>
<a class="{{ $active === 'products' ? 'active' : '' }}" href="{{ route('products.index') }}">▣ محصولات</a>
<a class="{{ $active === 'distribution-companies' ? 'active' : '' }}" href="{{ route('distribution-companies.index') }}">▤ شرکت‌های پخش</a>
<a class="{{ $active === 'brands' ? 'active' : '' }}" href="{{ route('brands.index') }}">◇ مدیریت برندها</a>
<a class="{{ $active === 'provinces' ? 'active' : '' }}" href="{{ route('provinces.index') }}">⌖ مدیریت استان‌ها</a>
<a class="{{ $active === 'visitors' ? 'active' : '' }}" href="{{ route('visitors.index') }}">♙ مدیریت ویزیتورها</a>
<span class="disabled">♙ کاربران و دسترسی‌ها <small class="soon">در آینده</small></span>
<div class="nav-label">مدیریت فروش</div>
<a class="{{ in_array($active, ['general-targets', 'product-targets'], true) ? 'active' : '' }}" href="{{ route('general-targets.index') }}">◎ تارگت</a>
<div style="margin:2px 10px 8px 0;padding:3px 10px 3px 0;border-right:2px solid #cbd5e1">
  <a class="{{ $active === 'product-targets' ? 'active' : '' }}" href="{{ route('product-targets.index') }}#targets-list" style="padding:8px 10px;font-size:12px;margin:0">↳ بارگذاری و بروزرسانی فروش</a>
</div>
<div class="nav-label">تنظیمات</div>
<a class="{{ $active === 'sms-settings' ? 'active' : '' }}" href="{{ route('sms-settings.index') }}">✉ تنظیمات سامانه پیامک</a>
<a class="{{ $active === 'visitor-auth-settings' ? 'active' : '' }}" href="{{ route('visitor-auth-settings.edit') }}">♙ رمز پیش‌فرض و ورود ویزیتورها</a>
<span class="disabled">⚙ تنظیمات سامانه <small class="soon">در آینده</small></span>
