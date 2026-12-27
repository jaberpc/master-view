<?php

namespace App\Services;

use App\Models\SmsSetting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class VisitorOtpSender
{
    public function sendWelcome(string $mobile, string $visitorCode, string $nationalId): void
    {
        $settings=SmsSetting::current();
        if(!$settings->is_enabled || !$settings->hasCredentials()) throw new RuntimeException('سامانه پیامک فعال یا کامل پیکربندی نشده است.');
        $message=strtr((string)($settings->welcome_message_template ?: 'حساب ماستر ویو فعال شد. کد ویزیتور: {visitor_code} | موبایل ورود: {mobile}'),['{visitor_code}'=>$visitorCode,'{mobile}'=>$mobile,'{national_id}'=>$nationalId]);
        $sender=trim((string)$settings->welcome_sender_number);
        if($sender==='' || $message==='') throw new RuntimeException('تنظیمات پیامک اطلاع‌رسانی کامل نیست.');
        $response=Http::asForm()->acceptJson()->timeout(15)->post('https://rest.payamak-panel.com/api/SendSMS/SendSMS',[
            'username'=>$settings->username,'password'=>$settings->api_key,'from'=>$sender,'to'=>$mobile,'text'=>$message,
        ]);
        if(!$response->successful()) throw new RuntimeException('ارسال پیامک اطلاع‌رسانی پذیرفته نشد.');
        $raw=trim($response->body()); $decoded=json_decode($raw,true);
        $value=is_array($decoded)&&array_key_exists('Value',$decoded)?$decoded['Value']:(is_scalar($decoded)&&json_last_error()===JSON_ERROR_NONE?$decoded:$raw);
        if(!is_numeric($value)||(float)$value<=0) throw new RuntimeException('سرویس‌دهنده ارسال پیامک اطلاع‌رسانی را تأیید نکرد.');
    }

    public function send(string $mobile, string $code): void
    {
        $settings = SmsSetting::current();
        if (! $settings->is_enabled || ! $settings->hasCredentials()) {
            throw new RuntimeException('سامانه پیامک فعال یا کامل پیکربندی نشده است.');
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

        if (! $response->successful()) {
            throw new RuntimeException('ارسال پیامک توسط سرویس‌دهنده پذیرفته نشد.');
        }

        $raw = trim($response->body());
        $decoded = json_decode($raw, true);
        $value = is_array($decoded) && array_key_exists('Value', $decoded)
            ? $decoded['Value']
            : (is_scalar($decoded) && json_last_error() === JSON_ERROR_NONE ? $decoded : $raw);

        if (! is_numeric($value) || (float) $value <= 0) {
            throw new RuntimeException('سرویس‌دهنده ارسال پیامک را تأیید نکرد.');
        }
    }
}
