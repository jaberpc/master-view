<?php

namespace App\Http\Controllers;

use App\Models\VisitorAuthSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class VisitorAuthSettingsController extends Controller
{
    public function edit()
    {
        abort_unless(auth()->user()?->isSystemAdmin(), 403);
        return view('settings.visitor-auth', ['settings' => VisitorAuthSetting::current()]);
    }

    public function update(Request $request)
    {
        abort_unless(auth()->user()?->isSystemAdmin(), 403);
        $data = $request->validate([
            'default_password' => ['nullable', 'string', 'min:4', 'max:100'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);
        $settings = VisitorAuthSetting::current();
        if (filled($data['default_password'] ?? null)) {
            $settings->default_password_hash = Hash::make($data['default_password']);
        }
        $settings->is_enabled = (bool) ($data['is_enabled'] ?? false);
        if ($settings->is_enabled && ! $settings->default_password_hash) {
            throw ValidationException::withMessages(['default_password' => 'برای فعال‌سازی، رمز پیش‌فرض را تعیین کنید.']);
        }
        $settings->save();

        return redirect()->route('visitor-auth-settings.edit')->with('success', 'تنظیمات ورود ویزیتورها ذخیره شد.');
    }
}
