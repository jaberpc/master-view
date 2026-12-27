<?php

namespace App\Http\Controllers;

use App\Models\SmsSetting;
use App\Services\VisitorOtpSender;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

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
            'welcome_sender_number' => ['required', 'string', 'max:30'],
            'welcome_message_template' => ['required', 'string', 'max:1000'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);

        $settings = SmsSetting::current();
        $settings->username = trim($data['username']);
        $settings->pattern_code = trim($data['pattern_code']);
        $settings->welcome_sender_number = trim($data['welcome_sender_number']);
        $settings->welcome_message_template = trim($data['welcome_message_template']);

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

    public function test(Request $request, VisitorOtpSender $sms)
    {
        $this->authorizeSystemAdmin();

        $data = $request->validate([
            'mobile' => ['required', 'regex:/^09[0-9]{9}$/'],
        ], [
            'mobile.regex' => 'شماره موبایل باید با فرمت 09123456789 وارد شود.',
        ]);

        try {
            $sms->send($data['mobile'], '123456');

            return back()->with('sms_test_success', 'درخواست پیامک OTP توسط ملی پیامک پذیرفته شد؛ دریافت پیامک روی گوشی مقصد را بررسی کنید.');
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->with('sms_test_error', $exception->getMessage());
        }
    }

    public function testWelcome(Request $request, VisitorOtpSender $sms)
    {
        $this->authorizeSystemAdmin();

        $data = $request->validate([
            'mobile' => ['required', 'regex:/^09[0-9]{9}$/'],
        ], [
            'mobile.regex' => 'شماره موبایل باید با فرمت 09123456789 وارد شود.',
        ]);

        try {
            $sms->sendWelcome($data['mobile'], 'TEST-370', '0000000000');

            return back()->with('welcome_sms_test_success', 'درخواست پیامک اطلاع‌رسانی از خط '.$this->senderNumber().' توسط ملی پیامک پذیرفته شد؛ دریافت پیامک روی گوشی مقصد را بررسی کنید.');
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->with('welcome_sms_test_error', $exception->getMessage());
        }
    }

    private function senderNumber(): string
    {
        return (string) (SmsSetting::current()->welcome_sender_number ?: 'تنظیم‌نشده');
    }

}
