<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Visitor;
use App\Models\VisitorAuthSetting;
use App\Models\VisitorLoginOtp;
use App\Services\VisitorLoginIdentity;
use App\Services\VisitorOtpSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    public function visitorLogin()
    {
        if (auth()->check()) {
            return redirect()->route(auth()->user()->isVisitor() ? 'visitor.home' : 'product-targets.index');
        }
        return view('auth.login');
    }

    public function adminLogin()
    {
        if (auth()->check() && !auth()->user()->isVisitor()) {
            return redirect()->route('admin.dashboard');
        }
        return view('auth.admin-login');
    }

    public function visitorHome()
    {
        abort_unless(auth()->user()->isVisitor(), 403);
        return view('visitor.home');
    }

    public function storeVisitor(Request $request, VisitorOtpSender $sms)
    {
        $mode = $request->input('mode', 'returning');
        if ($mode === 'first') {
            $data = $request->validate([
                'visitor_code' => ['required', 'string', 'max:100'],
                'password' => ['required', 'string', 'max:255'],
            ]);
            $settings = VisitorAuthSetting::current();
            if (! $settings->is_enabled || ! $settings->default_password_hash || ! Hash::check($data['password'], $settings->default_password_hash)) {
                throw ValidationException::withMessages(['visitor_code' => 'کد ویزیتور یا رمز پیش‌فرض صحیح نیست یا ورود اولیه فعال نیست.']);
            }

            // visitor_code is only unique inside a distribution company; reject ambiguous codes.
            $matches = Visitor::query()->where('visitor_code', trim($data['visitor_code']))->where('is_active', true)->limit(2)->get();
            if ($matches->count() !== 1) {
                throw ValidationException::withMessages(['visitor_code' => 'کد ویزیتور نامعتبر یا بین چند شرکت مشترک است؛ با مدیر سامانه تماس بگیرید.']);
            }
            $visitor = $matches->first();
            $user = $visitor->user;
            if (! $user || ! $user->isVisitor() || ! $user->is_active || $user->first_login_completed_at) {
                throw ValidationException::withMessages(['visitor_code' => 'این حساب قبلاً فعال شده یا امکان ورود اولیه ندارد.']);
            }
            $mobile = VisitorLoginIdentity::mobile((string) $visitor->mobile_number);
            if (! preg_match('/^09[0-9]{9}$/', $mobile)) {
                throw ValidationException::withMessages(['visitor_code' => 'شماره موبایل ثبت‌شده برای این ویزیتور معتبر نیست.']);
            }

            $recent = VisitorLoginOtp::where('visitor_id', $visitor->id)->where('created_at', '>=', now()->subSeconds(60))->exists();
            if ($recent) {
                throw ValidationException::withMessages(['visitor_code' => 'برای جلوگیری از ارسال مکرر، یک دقیقه بعد دوباره تلاش کنید.']);
            }
            $code = (string) random_int(100000, 999999);
            try {
                $sms->send($mobile, $code);
            } catch (Throwable $e) {
                report($e);
                throw ValidationException::withMessages(['visitor_code' => 'ارسال پیامک انجام نشد. تنظیمات پیامک و الگوی آن را بررسی کنید.']);
            }
            VisitorLoginOtp::create([
                'visitor_id' => $visitor->id,
                'code_hash' => hash_hmac('sha256', $code, (string) config('app.key')),
                'expires_at' => now()->addMinutes(2),
            ]);
            $request->session()->put('visitor_otp_id', $visitor->id);
            return redirect()->route('visitor.otp.form')->with('status', 'کد تأیید ارسال شد.');
        }

        $data = $request->validate([
            'mobile' => ['required', 'string', 'max:30'],
            'national_id' => ['required', 'string', 'max:20'],
        ]);
        $mobile = VisitorLoginIdentity::mobile($data['mobile']);
        $nationalId = VisitorLoginIdentity::digits($data['national_id']);
        if (! preg_match('/^09[0-9]{9}$/', $mobile) || ! preg_match('/^[0-9]{10}$/', $nationalId)) {
            throw ValidationException::withMessages(['mobile' => 'شماره موبایل یا کد ملی معتبر نیست.']);
        }
        $visitor = Visitor::query()
            ->where('mobile_login_hash', VisitorLoginIdentity::hash($mobile))
            ->where('national_id_login_hash', VisitorLoginIdentity::nationalIdHash($nationalId))
            ->where('is_active', true)->first();
        $user = $visitor?->user;
        if (! $user || ! $user->isVisitor() || ! $user->is_active || ! $user->first_login_completed_at) {
            throw ValidationException::withMessages(['mobile' => 'اطلاعات ورود صحیح نیست یا حساب هنوز فعال‌سازی اولیه نشده است.']);
        }
        Auth::login($user, $request->boolean('remember'));
        $user->forceFill(['last_login_at' => now()])->save();
        $request->session()->regenerate();
        return redirect()->intended(route('visitor.home'));
    }

    public function otpForm(Request $request)
    {
        abort_unless($request->session()->has('visitor_otp_id'), 403);
        return view('auth.visitor-otp');
    }

    public function verifyVisitorOtp(Request $request)
    {
        $visitorId = $request->session()->get('visitor_otp_id');
        abort_unless($visitorId, 403);
        $data = $request->validate(['code' => ['required', 'string', 'max:6']]);
        $code = VisitorLoginIdentity::digits($data['code']);
        $otp = VisitorLoginOtp::where('visitor_id', $visitorId)->whereNull('consumed_at')->latest('id')->first();
        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= 5) {
            throw ValidationException::withMessages(['code' => 'کد تأیید منقضی شده است؛ ورود اولیه را دوباره آغاز کنید.']);
        }
        $otp->increment('attempts');
        $expected = hash_hmac('sha256', $code, (string) config('app.key'));
        if (! hash_equals($otp->code_hash, $expected)) {
            throw ValidationException::withMessages(['code' => 'کد تأیید صحیح نیست.']);
        }
        $otp->forceFill(['consumed_at' => now()])->save();
        $visitor = Visitor::findOrFail($visitorId);
        $user = $visitor->user;
        abort_unless($user && $user->isVisitor() && $user->is_active && $visitor->is_active, 403);
        $user->forceFill(['first_login_completed_at' => now(), 'last_login_at' => now()])->save();
        $request->session()->forget('visitor_otp_id');
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('visitor.profile')->with('success', 'ورود اولیه تأیید شد. از این پس با موبایل و کد ملی وارد شوید.');
    }

    public function storeAdmin(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $user = User::where('email', $data['email'])->first();
        $ok = $user && !$user->isVisitor()
            && Auth::attempt(['email' => $data['email'], 'password' => $data['password'], 'is_active' => true], $request->boolean('remember'));
        if (!$ok) {
            throw ValidationException::withMessages(['email' => 'ایمیل یا رمز عبور صحیح نیست یا حساب غیرفعال است.']);
        }
        $user->forceFill(['last_login_at' => now()])->save();
        $request->session()->regenerate();
        return redirect()->intended(route('product-targets.index'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('visitor.login');
    }
}
