<?php

namespace App\Http\Controllers;

use App\Models\SmsSetting;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SmsSettingsController extends Controller
{
    private function authorizeSystemAdmin(): void
    {
        abort_unless(auth()->user()?->isSystemAdmin(), 403);
    }

    public function index()
    {
        $this->authorizeSystemAdmin();
        $settings = SmsSetting::current();

        return view('settings.sms', [
            'settings' => $settings,
            'hasApiKey' => filled($settings->api_key),
        ]);
    }

    public function update(Request $request)
    {
        $this->authorizeSystemAdmin();

        $data = $request->validate([
            'username' => ['required', 'string', 'max:150'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'pattern_code' => ['required', 'string', 'max:100'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);

        $settings = SmsSetting::current();
        $settings->username = trim($data['username']);
        $settings->pattern_code = trim($data['pattern_code']);

        // An empty key means keep the existing encrypted key; it is never returned to the browser.
        if (filled($data['api_key'] ?? null)) {
            $settings->api_key = $data['api_key'];
        }

        $settings->is_enabled = (bool) ($data['is_enabled'] ?? false);

        if ($settings->is_enabled && ! $settings->hasCredentials()) {
            throw ValidationException::withMessages([
                'is_enabled' => 'برای فعال‌سازی، نام کاربری، کلید API و کد الگو باید تکمیل باشند.',
            ]);
        }

        $settings->save();

        return redirect()->route('sms-settings.index')->with('success', 'تنظیمات سامانه پیامک ذخیره شد.');
    }
}
