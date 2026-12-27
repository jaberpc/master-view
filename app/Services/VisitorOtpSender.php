<?php

namespace App\\Services;

use App\\Models\\SmsSetting;
use Illuminate\\Support\\Facades\\Http;
use Illuminate\\Http\\Client\\Response;
use RuntimeException;

class VisitorOtpSender
{
    public function sendWelcome(string $mobile, string $visitorCode, string $nationalId): void
    {
        $settings = SmsSetting::current();
        if (! $settings->is_enabled || ! filled($settings->username) || ! filled($settings->api_key)) {
            throw new RuntimeException('سامانه پیامک فعال یا اطلاعات اتصال آن کامل نیست.');
        }

        $template = (string) ($settings->welcome_message_template ?: 'حساب ماستر ویو فعال شد. کد پرسنلی ویزیتور: {visitor_code} | موبایل ورود: {mobile}');
        $template = str_replace('کد ویزیتور:', 'کد پرسنلی ویزیتور:', $template);
        $message = strtr(
            $template,
            ['{visitor_code}' => $visitorCode, '{mobile}' => $mobile, '{national_id}' => $nationalId]
        );
        // Keep the service fallback consistent with the sender displayed in the settings UI.
        $sender = trim((string) ($settings->welcome_sender_number ?: '2143995000'));
        if ($sender === '' || $message === '') {
            throw new RuntimeException('شماره فرستنده یا متن پیامک اطلاع‌رسانی تنظیم نشده است.');
        }

        $response = Http::asForm()->acceptJson()->timeout(15)->post(
            'https://rest.payamak-panel.com/api/SendSMS/SendSMS',
            [
                'username' => $settings->username,
                'password' => $settings->api_key,
                'from' => $sender,
                'to' => $mobile,
                'text' => $message,
            ]
        );

        $this->assertProviderAccepted($response, 'پیامک اطلاع‌رسانی');
    }

    public function send(string $mobile, string $code): void
    {
        $settings = SmsSetting::current();
        if (! $settings->is_enabled || ! filled($settings->username) || ! filled($settings->api_key) || ! filled($settings->pattern_code)) {
            throw new RuntimeException('سامانه پیامک یا تنظیمات الگوی پیامک فعال و کامل نیست.');
        }

        $response = Http::asForm()->acceptJson()->timeout(15)->post(
            'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber',
            [
                'username' => $settings->username,
                'password' => $settings->api_key,
                'text' => $code,
                'to' => $mobile,
                'bodyId' => $settings->pattern_code,
            ]
        );

        $this->assertProviderAccepted($response, 'پیامک کد تأیید');
    }

    private function assertProviderAccepted(Response $response, string $purpose): void
    {
        if (! $response->successful()) {
            throw new RuntimeException($purpose.' به دلیل خطای ارتباطی سرویس‌دهنده پذیرفته نشد (HTTP '.$response->status().').');
        }

        $payload = $response->json();
        $value = is_array($payload) && array_key_exists('Value', $payload)
            ? $payload['Value']
            : (is_scalar($payload) ? $payload : trim($response->body()));

        // When RetStatus is present it is the provider's explicit processing status.
        if (is_array($payload) && array_key_exists('RetStatus', $payload)) {
            if ((int) $payload['RetStatus'] === 1) {
                return;
            }

            throw new RuntimeException($purpose.' توسط ملی پیامک رد شد: '.$this->providerError($value));
        }

        // Without RetStatus, Value is either a message record ID or an error code.
        // Small positive values (including 1..19) are provider error codes, not success.
        if (is_numeric($value) && (float) $value > 19) {
            return;
        }

        throw new RuntimeException($purpose.' توسط ملی پیامک رد شد: '.$this->providerError($value));
    }

    private function providerError(mixed $value): string
    {
        $code = is_numeric($value) ? (int) $value : null;

        return match ($code) {
            0 => 'نام کاربری یا کلید API صحیح نیست (کد ۰).',
            2 => 'اعتبار پنل پیامک کافی نیست (کد ۲).',
            3, 19 => 'محدودیت ارسال روزانه پنل یا API تکمیل شده است (کد '.$code.').',
            5 => 'شماره فرستنده معتبر یا فعال نیست (کد ۵).',
            6 => 'ارسال از این خط برای وب‌سرویس مجاز نیست (کد ۶).',
            9 => 'ارسال از خط عمومی از طریق این وب‌سرویس مجاز نیست؛ خط خدماتی یا روش مجاز لازم است (کد ۹).',
            10 => 'حساب کاربری پنل پیامک فعال نیست (کد ۱۰).',
            11 => 'سرویس‌دهنده ارسال پیامک را انجام نداده است (کد ۱۱).',
            12 => 'مدارک حساب پنل پیامک کامل نیست (کد ۱۲).',
            14 => 'متن پیامک شامل لینک غیرمجاز است (کد ۱۴).',
            15 => 'متن پیامک با محدودیت محتوایی سرویس‌دهنده مطابقت ندارد (کد ۱۵).',
            16 => 'شماره گیرنده توسط سرویس‌دهنده معتبر شناخته نشد (کد ۱۶).',
            17 => 'متن پیامک خالی است (کد ۱۷).',
            18 => 'شماره موبایل گیرنده معتبر نیست (کد ۱۸).',
            default => 'کد پاسخ سرویس‌دهنده: '.(is_scalar($value) ? (string) $value : 'نامشخص').'.',
        };
    }
}
