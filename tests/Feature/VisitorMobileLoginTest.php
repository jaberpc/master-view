<?php

namespace Tests\Feature;

use App\Models\DistributionCompany;
use App\Models\User;
use App\Models\Visitor;
use App\Models\VisitorAuthSetting;
use App\Models\VisitorLoginOtp;
use App\Services\VisitorLoginIdentity;
use App\Services\VisitorOtpSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class VisitorMobileLoginTest extends TestCase
{
    use RefreshDatabase;

    private function visitor(string $code = 'V-1', bool $active = true): Visitor
    {
        $company = DistributionCompany::create(['code' => 'LOGIN-'.uniqid(), 'name' => 'شرکت ورود '.uniqid()]);
        $visitor = Visitor::create([
            'distribution_company_id' => $company->id,
            'visitor_code' => $code,
            'first_name' => 'علی',
            'last_name' => 'رضایی',
            'national_id' => '1234567890',
            'national_id_login_hash' => VisitorLoginIdentity::nationalIdHash('1234567890'),
            'mobile_number' => '09123456789',
            'mobile_login_hash' => VisitorLoginIdentity::hash('09123456789'),
            'is_active' => $active,
        ]);
        $visitor->user()->create([
            'name' => 'علی رضایی',
            'email' => null,
            'password' => 'legacy-password',
            'role' => User::ROLE_VISITOR,
            'is_active' => $active,
        ]);
        return $visitor;
    }

    public function test_visitor_can_login_with_mobile_and_national_id_after_first_setup(): void
    {
        $visitor = $this->visitor();
        $visitor->user->forceFill(['first_login_completed_at' => now(), 'mobile_verified_at' => now()])->save();

        $this->post(route('login.store'), ['mode' => 'returning', 'mobile' => '۰۹۱۲۳۴۵۶۷۸۹', 'national_id' => '۱۲۳۴۵۶۷۸۹۰'])
            ->assertRedirect(route('visitor.home'));
        $this->assertAuthenticatedAs($visitor->user);
    }

    public function test_first_login_collects_identity_and_activates_directly_after_otp(): void
    {
        $visitor = $this->visitor();
        VisitorAuthSetting::create(['id' => 1, 'default_password_hash' => Hash::make('temporary-default'), 'is_enabled' => true]);
        $plainCode = null;
        $sender = Mockery::mock(VisitorOtpSender::class);
        $sender->shouldReceive('send')->once()->with('09987654321', Mockery::type('string'))->andReturnUsing(function ($mobile, $code) use (&$plainCode) { $plainCode = $code; });
        $sender->shouldReceive('sendWelcome')->once()->with('09987654321', $visitor->visitor_code, '1234567890');
        $this->app->instance(VisitorOtpSender::class, $sender);

        $this->post(route('login.store'), ['mode' => 'first', 'visitor_code' => $visitor->visitor_code, 'password' => 'temporary-default'])
            ->assertRedirect(route('visitor.onboarding.form'))
            ->assertSessionHas('visitor_onboarding_id', $visitor->id);
        $this->assertGuest();

        $this->post(route('visitor.onboarding.send-otp'), ['mobile' => '09987654321', 'national_id' => '1234567890'])
            ->assertRedirect(route('visitor.otp.form'));
        $this->assertGuest();
        $this->post(route('visitor.otp.verify'), ['code' => $plainCode])->assertRedirect(route('visitor.home'));
        $this->assertAuthenticatedAs($visitor->user->fresh());
        $this->assertDatabaseHas('visitors', [
            'id' => $visitor->id,
            'mobile_login_hash' => VisitorLoginIdentity::hash('09987654321'),
            'national_id_login_hash' => VisitorLoginIdentity::nationalIdHash('1234567890'),
        ]);
        $this->assertNotNull($visitor->user->fresh()->first_login_completed_at);
    }

    public function test_otp_requires_six_digits_and_locks_after_five_invalid_attempts(): void
    {
        $visitor = $this->visitor('V-OTP-LOCK');
        $mobile = '09987654321';
        $nationalId = '1234567890';
        $otp = VisitorLoginOtp::create([
            'visitor_id' => $visitor->id,
            'code_hash' => hash_hmac('sha256', '654321', (string) config('app.key')),
            'expires_at' => now()->addMinutes(2),
        ]);

        $session = [
            'visitor_otp_id' => $visitor->id,
            'visitor_pending_mobile' => $mobile,
            'visitor_pending_national_id' => $nationalId,
        ];

        $this->withSession($session)
            ->from(route('visitor.otp.form'))
            ->post(route('visitor.otp.verify'), ['code' => '123'])
            ->assertSessionHasErrors('code');

        $this->assertSame(0, $otp->fresh()->attempts);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->withSession($session)
                ->from(route('visitor.otp.form'))
                ->post(route('visitor.otp.verify'), ['code' => '111111'])
                ->assertSessionHasErrors('code');
        }

        $this->assertSame(5, $otp->fresh()->attempts);

        $this->withSession($session)
            ->from(route('visitor.otp.form'))
            ->post(route('visitor.otp.verify'), ['code' => '654321'])
            ->assertSessionHasErrors('code');

        $this->assertSame(5, $otp->fresh()->attempts);
        $this->assertNull($otp->fresh()->consumed_at);
        $this->assertNull($visitor->user->fresh()->first_login_completed_at);
    }

    public function test_legacy_profile_completion_sends_welcome_sms_after_saving_profile(): void
    {
        $visitor = $this->visitor('V-PROFILE');
        $visitor->user->forceFill(['mobile_verified_at' => now()])->save();

        $sender = Mockery::mock(VisitorOtpSender::class);
        $sender->shouldReceive('sendWelcome')->once()->with('09123456789', 'V-PROFILE', '1234567890');
        $this->app->instance(VisitorOtpSender::class, $sender);

        $this->actingAs($visitor->user)
            ->post(route('visitor.profile.complete'), [
                'first_name' => 'علی',
                'last_name' => 'رضایی تکمیل‌شده',
                'national_id' => '1234567890',
            ])
            ->assertRedirect(route('visitor.home'))
            ->assertSessionHas('success');

        $this->assertSame('رضایی تکمیل‌شده', $visitor->fresh()->last_name);
        $this->assertNotNull($visitor->user->fresh()->first_login_completed_at);
    }

    public function test_ambiguous_visitor_code_is_rejected_for_first_login(): void
    {
        $visitor = $this->visitor('DUP-CODE');
        $this->visitor('DUP-CODE');
        VisitorAuthSetting::create(['id' => 1, 'default_password_hash' => Hash::make('temporary-default'), 'is_enabled' => true]);
        $sender = Mockery::mock(VisitorOtpSender::class);
        $sender->shouldNotReceive('send');
        $this->app->instance(VisitorOtpSender::class, $sender);

        $this->from(route('visitor.login'))->post(route('login.store'), [
            'mode' => 'first', 'visitor_code' => $visitor->visitor_code, 'password' => 'temporary-default',
        ])->assertSessionHasErrors('visitor_code');
        $this->assertGuest();
    }

    public function test_inactive_visitor_cannot_login(): void
    {
        $visitor = $this->visitor('V-INACTIVE', false);
        $this->from(route('visitor.login'))->post(route('login.store'), [
            'mode' => 'returning', 'mobile' => '09123456789', 'national_id' => '1234567890',
        ])->assertSessionHasErrors('mobile');
        $this->assertGuest();
    }

    public function test_admin_email_login_remains_supported(): void
    {
        $admin = User::create(['name' => 'مدیر', 'email' => 'admin-login@example.test', 'password' => 'admin-secret', 'role' => User::ROLE_SYSTEM_ADMIN, 'is_active' => true]);
        $this->post(route('admin.login.store'), ['email' => 'admin-login@example.test', 'password' => 'admin-secret'])
            ->assertRedirect(route('product-targets.index'));
        $this->assertAuthenticatedAs($admin);
    }


    public function test_expired_otp_is_rejected_without_consuming_an_attempt(): void
    {
        $visitor = $this->visitor('V-OTP-EXPIRED');
        $otp = VisitorLoginOtp::create([
            'visitor_id' => $visitor->id,
            'code_hash' => hash_hmac('sha256', '654321', (string) config('app.key')),
            'expires_at' => now()->addMinutes(2),
        ]);

        $this->travel(3)->minutes();

        $this->withSession([
            'visitor_otp_id' => $visitor->id,
            'visitor_pending_mobile' => '09987654321',
            'visitor_pending_national_id' => '1234567890',
        ])->from(route('visitor.otp.form'))
            ->post(route('visitor.otp.verify'), ['code' => '654321'])
            ->assertSessionHasErrors('code');

        $this->assertSame(0, $otp->fresh()->attempts);
        $this->assertNull($otp->fresh()->consumed_at);
        $this->assertNull($visitor->user->fresh()->first_login_completed_at);
    }

    public function test_successfully_verified_otp_cannot_be_reused(): void
    {
        $visitor = $this->visitor('V-OTP-ONCE');
        $otp = VisitorLoginOtp::create([
            'visitor_id' => $visitor->id,
            'code_hash' => hash_hmac('sha256', '654321', (string) config('app.key')),
            'expires_at' => now()->addMinutes(2),
        ]);
        $sender = Mockery::mock(VisitorOtpSender::class);
        $sender->shouldReceive('sendWelcome')->once()->with('09987654321', $visitor->visitor_code, '1234567890');
        $this->app->instance(VisitorOtpSender::class, $sender);

        $session = [
            'visitor_otp_id' => $visitor->id,
            'visitor_pending_mobile' => '09987654321',
            'visitor_pending_national_id' => '1234567890',
        ];

        $this->withSession($session)
            ->post(route('visitor.otp.verify'), ['code' => '654321'])
            ->assertRedirect(route('visitor.home'));

        $this->assertNotNull($otp->fresh()->consumed_at);
        $this->assertAuthenticatedAs($visitor->user->fresh());

        $this->withSession($session)
            ->from(route('visitor.otp.form'))
            ->post(route('visitor.otp.verify'), ['code' => '654321'])
            ->assertSessionHasErrors('code');
    }

    public function test_onboarding_otp_cannot_be_requested_again_within_sixty_seconds(): void
    {
        $visitor = $this->visitor('V-OTP-RESEND');
        $sender = Mockery::mock(VisitorOtpSender::class);
        $sender->shouldReceive('send')->once()->with('09987654321', Mockery::type('string'));
        $this->app->instance(VisitorOtpSender::class, $sender);

        $session = ['visitor_onboarding_id' => $visitor->id];
        $payload = ['mobile' => '09987654321', 'national_id' => '1234567890'];

        $this->withSession($session)
            ->post(route('visitor.onboarding.send-otp'), $payload)
            ->assertRedirect(route('visitor.otp.form'));

        $this->withSession($session)
            ->from(route('visitor.onboarding.form'))
            ->post(route('visitor.onboarding.send-otp'), $payload)
            ->assertSessionHasErrors('mobile');

        $this->assertSame(1, VisitorLoginOtp::where('visitor_id', $visitor->id)->count());
    }

}
