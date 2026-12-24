<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BrandController extends Controller
{
    private function authorizeManagement(): void
    {
        abort_unless(auth()->user()->isSystemAdmin(), 403, 'فقط مدیر کل سامانه مجاز به مدیریت برندها است.');
    }

    public function index()
    {
        $this->authorizeManagement();
        $brands = Brand::query()->withCount('products')->orderBy('sort_order')->orderBy('persian_name')->get();
        return view('brands.index', compact('brands'));
    }

    public function store(Request $request)
    {
        $this->authorizeManagement();
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._ -]+$/', 'unique:brands,code'],
            'persian_name' => ['required', 'string', 'max:150'],
            'english_name' => ['required', 'string', 'max:150', 'unique:brands,name'],
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'description' => ['nullable', 'string', 'max:2000'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], [
            'code.regex' => 'کد برند فقط می‌تواند شامل حروف انگلیسی، عدد، فاصله، نقطه، خط تیره و زیرخط باشد.',
            'english_name.unique' => 'این نام انگلیسی قبلاً ثبت شده است.',
            'logo.required' => 'بارگذاری لوگوی برند الزامی است.',
            'logo.image' => 'فایل لوگو باید یک تصویر معتبر باشد.',
            'logo.mimes' => 'فرمت لوگو باید JPG، PNG یا WebP باشد.',
            'logo.max' => 'حجم لوگو نباید بیشتر از ۲ مگابایت باشد.',
        ]);

        $logoPath = $this->storeLogo($request);
        Brand::create([
            'code' => $data['code'], 'name' => $data['english_name'],
            'persian_name' => $data['persian_name'], 'english_name' => $data['english_name'],
            'logo_path' => $logoPath, 'description' => $data['description'] ?? null,
            'website_url' => $data['website_url'] ?? null, 'sort_order' => $data['sort_order'] ?? 0,
        ]);

        return redirect()->route('brands.index')->with('success', 'برند با موفقیت ثبت شد.');
    }

    public function update(Request $request, Brand $brand)
    {
        $this->authorizeManagement();
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._ -]+$/', Rule::unique('brands', 'code')->ignore($brand->id)],
            'persian_name' => ['required', 'string', 'max:150'],
            'english_name' => ['required', 'string', 'max:150', Rule::unique('brands', 'name')->ignore($brand->id)],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'description' => ['nullable', 'string', 'max:2000'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], [
            'code.regex' => 'کد برند فقط می‌تواند شامل حروف انگلیسی، عدد، فاصله، نقطه، خط تیره و زیرخط باشد.',
            'english_name.unique' => 'این نام انگلیسی قبلاً ثبت شده است.',
            'logo.image' => 'فایل لوگو باید یک تصویر معتبر باشد.',
            'logo.mimes' => 'فرمت لوگو باید JPG، PNG یا WebP باشد.',
            'logo.max' => 'حجم لوگو نباید بیشتر از ۲ مگابایت باشد.',
        ]);

        $oldLogo = $brand->logo_path;
        $newLogo = $request->hasFile('logo') ? $this->storeLogo($request) : $oldLogo;
        $brand->update([
            'code' => $data['code'], 'name' => $data['english_name'],
            'persian_name' => $data['persian_name'], 'english_name' => $data['english_name'],
            'logo_path' => $newLogo, 'description' => $data['description'] ?? null,
            'website_url' => $data['website_url'] ?? null, 'sort_order' => $data['sort_order'] ?? 0,
        ]);

        if ($newLogo !== $oldLogo) {
            $this->deleteLogo($oldLogo);
        }

        return redirect()->route('brands.index')->with('success', 'اطلاعات برند به‌روزرسانی شد.');
    }

    public function toggleStatus(Brand $brand)
    {
        $this->authorizeManagement();
        $brand->update(['is_active' => ! $brand->is_active]);
        return redirect()->route('brands.index')->with('success', $brand->is_active ? 'برند فعال شد.' : 'برند غیرفعال شد؛ سوابق آن حفظ شده‌اند.');
    }

    private function storeLogo(Request $request): string
    {
        $directory = public_path('brand-logos');
        File::ensureDirectoryExists($directory);
        $file = $request->file('logo');
        $filename = Str::uuid()->toString().'.'.$file->extension();
        $file->move($directory, $filename);
        return 'brand-logos/'.$filename;
    }

    private function deleteLogo(?string $path): void
    {
        if ($path && str_starts_with($path, 'brand-logos/')) {
            $fullPath = public_path($path);
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
    }
}
