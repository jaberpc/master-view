<?php

namespace Tests\\Unit;

use App\\Models\\SmsSetting;
use App\\Services\\VisitorOtpSender;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Illuminate\\Support\\Facades\\Http;
use RuntimeException;
use Tests\\TestCase;

class VisitorOtpSenderTest extends TestCase
{
    use RefreshDatabase;

    private function configureSms(): void
    {
        SmsSetting::create([
            'id' => 1,
            'provider' => 'melipayamak',
            'username' => 'test-user',
            'api_key' => 'test-api-key',
            'pattern_code' => '12345',
            'welcome_sender_number' => '2143995000',
            'welcome_message_template' => 'فعال‌سازی {visitor_code} برای {mobile}',
            'is_enabled' => true,
        ]);
    }

    public function test_welcome_sender_error_code_is_not_mistaken_for_success(): void
    {
        $this->configureSms();
        Http::fake(['*' => Http::response(['Value' => 5], 200)]);

        try {
            app(VisitorOtpSender::class)->sendWelcome('09123456789', '370', '1234567890');
            $this->fail('A sender error code must throw an exception.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('شماره فرستنده', $exception->getMessage());
        }
    }

    public function test_welcome_sender_rejects_non_success_retstatus_even_with_record_id(): void
    {
        $this->configureSms();
        Http::fake(['*' => Http::response(['Value' => 123456, 'RetStatus' => 0], 200)]);

        $this->expectException(RuntimeException::class);
        app(VisitorOtpSender::class)->sendWelcome('09123456789', '370', '1234567890');
    }

    public function test_welcome_sender_uses_the_configured_default_when_sender_is_blank(): void
    {
        $this->configureSms();
        SmsSetting::query()->whereKey(1)->update(['welcome_sender_number' => '']);
        Http::fake(['*' => Http::response(['Value' => 123456, 'RetStatus' => 1], 200)]);

        app(VisitorOtpSender::class)->sendWelcome('09123456789', '370', '1234567890');

        Http::assertSent(fn ($request) => $request['from'] === '2143995000' && $request['to'] === '09123456789');
    }

    public function test_welcome_sender_accepts_explicit_provider_success(): void
    {
        $this->configureSms();
        Http::fake(['*' => Http::response(['Value' => 123456, 'RetStatus' => 1], 200)]);

        app(VisitorOtpSender::class)->sendWelcome('09123456789', '370', '1234567890');
        Http::assertSent(fn ($request) => $request['from'] === '2143995000' && $request['to'] === '09123456789');
    }
}
