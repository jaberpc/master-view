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
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    public function visitorLogin()
    {
        if (auth()->check()) return redirect()->route(auth()->user()->isVisitor() ? 'visitor.home' : 'product-targets.index');
        return view('auth.login');
    }
    public function adminLogin()
    {
        if (auth()->check() && !auth()->user()->isVisitor()) return redirect()->route('admin.dashboard');
        return view('auth.admin-login');
    }
    public function visitorHome()
    {
        abort_unless(auth()->user()->isVisitor(), 403);
        return view('visitor.home');
    }
    public function storeVisitor(Request $request)
    {
        if ($request->input('mode', 'returning') === 'first') {
            $data = $request->validate(['visitor_code' => ['required','string','max:100'], 'password' => ['required','string','max:255']]);
            $settings = VisitorAuthSetting::current();
            if (!$settings->is_enabled || !$settings->default_password_hash || !Hash::check($data['password'], $settings->default_password_hash)) {
                throw ValidationException::withMessages(['visitor_code' => 'کد پرسنلی ویزیتور یا رمز پیش‌فرض صحیح نیست یا ورود اولیه فعال نیست.']);
            }
            $matches = Visitor::query()->where('visitor_code', trim($data['visitor_code']))->where('is_active', true)->limit(2)->get();
            if ($matches->count() !== 1) throw ValidationException::withMessages(['visitor_code' => 'کد پرسنلی ویزیتور نامعتبر یا بین چند شرکت مشترک است؛ با مدیر سامانه تماس بگیرید.']);
            $visitor = $matches->first();
            $user = $visitor->user;
            if (!$user || !$user->isVisitor() || !$user->is_active || $user->first_login_completed_at) {
                throw ValidationException::withMessages(['visitor_code' => 'این حساب قبلاً فعال شده یا امکان ورود اولیه ندارد.']);
            }
            $request->session()->forget(['visitor_otp_id','visitor_onboarding_id','visitor_pending_mobile','visitor_pending_national_id']);
            $request->session()->put('visitor_onboarding_id', $visitor->id);
            return redirect()->route('visitor.onboarding.form');
        }
        $data = $request->validate(['mobile'=>['required','string','max:30'],'national_id'=>['required','string','max:20']]);
        $mobile = VisitorLoginIdentity::mobile($data['mobile']);
        $nationalId = VisitorLoginIdentity::digits($data['national_id']);
        if (!preg_match('/^09[0-9]{9}$/',$mobile) || !preg_match('/^[0-9]{10}$/',$nationalId)) {
            throw ValidationException::withMessages(['mobile'=>'شماره موبایل یا کد ملی معتبر نیست.']);
        }
        $visitor = Visitor::query()->where('mobile_login_hash',VisitorLoginIdentity::hash($mobile))->where('national_id_login_hash',VisitorLoginIdentity::nationalIdHash($nationalId))->where('is_active',true)->first();
        $user = $visitor?->user;
        if (!$user || !$user->isVisitor() || !$user->is_active || !$user->first_login_completed_at) {
            throw ValidationException::withMessages(['mobile'=>'اطلاعات ورود صحیح نیست یا حساب هنوز فعال‌سازی اولیه نشده است.']);
        }
        Auth::login($user,$request->boolean('remember'));
        $user->forceFill(['last_login_at'=>now()])->save();
        $request->session()->regenerate();
        return redirect()->intended(route('visitor.home'));
    }
    public function onboardingForm(Request $request)
    {
        $id = $request->session()->get('visitor_onboarding_id');
        abort_unless($id, 403);
        $visitor = Visitor::findOrFail($id);
        abort_unless($visitor->is_active && $visitor->user && $visitor->user->isVisitor() && $visitor->user->is_active && !$visitor->user->first_login_completed_at, 403);
        return view('auth.visitor-onboarding');
    }

    public function sendOnboardingOtp(Request $request, VisitorOtpSender $sms)
    {
        $id = $request->session()->get('visitor_onboarding_id');
        abort_unless($id, 403);
        $visitor = Visitor::findOrFail($id);
        $user = $visitor->user;
        abort_unless($visitor->is_active && $user && $user->isVisitor() && $user->is_active && !$user->first_login_completed_at, 403);
        $data = $request->validate(['mobile'=>['required','string','max:30'],'national_id'=>['required','string','max:20']]);
        $mobile = VisitorLoginIdentity::mobile($data['mobile']);
        $nationalId = VisitorLoginIdentity::digits($data['national_id']);
        if (!preg_match('/^09[0-9]{9}$/',$mobile)) throw ValidationException::withMessages(['mobile'=>'شماره موبایل باید با قالب 09123456789 وارد شود.']);
        if (!preg_match('/^[0-9]{10}$/',$nationalId)) throw ValidationException::withMessages(['national_id'=>'کد ملی باید ۱۰ رقم باشد.']);
        $mobileHash = VisitorLoginIdentity::hash($mobile);
        $nationalHash = VisitorLoginIdentity::nationalIdHash($nationalId);
        if (Visitor::where('mobile_login_hash',$mobileHash)->where('id','!=',$id)->exists()) throw ValidationException::withMessages(['mobile'=>'این شماره موبایل قبلاً ثبت شده است.']);
        if (Visitor::where('national_id_login_hash',$nationalHash)->where('id','!=',$id)->exists()) throw ValidationException::withMessages(['national_id'=>'این کد ملی قبلاً ثبت شده است.']);
        if (VisitorLoginOtp::where('visitor_id',$id)->where('created_at','>=',now()->subSeconds(60))->exists()) throw ValidationException::withMessages(['mobile'=>'برای جلوگیری از ارسال مکرر، یک دقیقه بعد دوباره تلاش کنید.']);
        $code = (string) random_int(100000,999999);
        try { $sms->send($mobile,$code); } catch (Throwable $e) { report($e); throw ValidationException::withMessages(['mobile'=>'ارسال پیامک انجام نشد؛ تنظیمات پیامک را بررسی کنید.']); }
        VisitorLoginOtp::create(['visitor_id'=>$id,'code_hash'=>hash_hmac('sha256',$code,(string)config('app.key')),'expires_at'=>now()->addMinutes(2)]);
        $request->session()->put(['visitor_otp_id'=>$id,'visitor_pending_mobile'=>$mobile,'visitor_pending_national_id'=>$nationalId]);
        return redirect()->route('visitor.otp.form')->with('status','کد تأیید به شماره واردشده ارسال شد.');
    }

    public function otpForm(Request $request)
    {
        abort_unless($request->session()->has('visitor_otp_id') && $request->session()->has('visitor_pending_mobile'),403);
        return view('auth.visitor-otp',['mobile'=>$request->session()->get('visitor_pending_mobile')]);
    }

    public function verifyVisitorOtp(Request $request, VisitorOtpSender $sms)
    {
        $id = $request->session()->get('visitor_otp_id');
        $mobile = $request->session()->get('visitor_pending_mobile');
        $nationalId = $request->session()->get('visitor_pending_national_id');
        abort_unless($id && $mobile && $nationalId, 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^[0-9۰-۹٠-٩]{6}$/'],
        ]);
        $code = VisitorLoginIdentity::digits($data['code']);
        $codeHash = hash_hmac('sha256', $code, (string) config('app.key'));

        // Lock and count attempts in the same transaction as OTP consumption.
        // This prevents concurrent requests from bypassing the five-attempt limit
        // or consuming the same OTP more than once.
        $result = DB::transaction(function () use ($id, $mobile, $nationalId, $codeHash) {
            $otp = VisitorLoginOtp::where('visitor_id', $id)
                ->whereNull('consumed_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $otp || $otp->expires_at->isPast()) {
                return ['status' => 'expired'];
            }

            if ($otp->attempts >= 5) {
                return ['status' => 'locked'];
            }

            $otp->attempts = $otp->attempts + 1;
            $otp->save();

            if (! hash_equals($otp->code_hash, $codeHash)) {
                return ['status' => 'invalid'];
            }

            $visitor = Visitor::lockForUpdate()->findOrFail($id);
            $user = $visitor->user;

            abort_unless(
                $visitor->is_active
                && $user
                && $user->isVisitor()
                && $user->is_active
                && ! $user->first_login_completed_at,
                403
            );

            $mobileHash = VisitorLoginIdentity::hash($mobile);
            $nationalHash = VisitorLoginIdentity::nationalIdHash($nationalId);

            if (Visitor::where('mobile_login_hash', $mobileHash)->where('id', '!=', $id)->exists()) {
                throw ValidationException::withMessages(['mobile' => 'این شماره موبایل هم‌زمان برای حساب دیگری ثبت شده است.']);
            }

            if (Visitor::where('national_id_login_hash', $nationalHash)->where('id', '!=', $id)->exists()) {
                throw ValidationException::withMessages(['national_id' => 'این کد ملی هم‌زمان برای حساب دیگری ثبت شده است.']);
            }

            $visitor->forceFill([
                'mobile_number' => $mobile,
                'mobile_login_hash' => $mobileHash,
                'national_id' => $nationalId,
                'national_id_login_hash' => $nationalHash,
            ])->save();

            $otp->forceFill(['consumed_at' => now()])->save();
            $user->forceFill([
                'mobile_verified_at' => now(),
                'first_login_completed_at' => now(),
                'last_login_at' => now(),
            ])->save();

            return [
                'status' => 'success',
                'visitor' => $visitor->fresh(),
                'user' => $user->fresh(),
            ];
        });

        if ($result['status'] !== 'success') {
            $message = match ($result['status']) {
                'invalid' => 'کد تأیید صحیح نیست.',
                'locked' => 'حداکثر تعداد تلاش مجاز انجام شده است؛ فعال‌سازی را دوباره آغاز کنید.',
                default => 'کد تأیید منقضی شده است؛ فعال‌سازی را دوباره آغاز کنید.',
            };

            throw ValidationException::withMessages(['code' => $message]);
        }

        $request->session()->forget([
            'visitor_otp_id',
            'visitor_onboarding_id',
            'visitor_pending_mobile',
            'visitor_pending_national_id',
        ]);

        Auth::login($result['user']);
        $request->session()->regenerate();

        try {
            $sms->sendWelcome($mobile, (string) $result['visitor']->visitor_code, $nationalId);
            $notice = ['success', 'حساب شما با موفقیت فعال شد.'];
        } catch (Throwable $e) {
            report($e);
            $notice = ['warning', 'حساب شما فعال شد، اما پیامک اطلاع‌رسانی ارسال نشد.'];
        }

        return redirect()->route('visitor.home')->with($notice[0], $notice[1]);
    }

    public function storeAdmin(Request $request)
    {
        $data = $request->validate(['email'=>['required','email','max:255'],'password'=>['required','string','max:255']]);
        $user = User::where('email',$data['email'])->first();
        $ok = $user && !$user->isVisitor() && Auth::attempt(['email'=>$data['email'],'password'=>$data['password'],'is_active'=>true],$request->boolean('remember'));
        if (!$ok) throw ValidationException::withMessages(['email'=>'ایمیل یا رمز عبور صحیح نیست یا حساب غیرفعال است.']);
        $user->forceFill(['last_login_at'=>now()])->save();
        $request->session()->regenerate();
        return redirect()->intended(route('product-targets.index'));
    }
    public function destroy(Request $request)
    {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('visitor.login');
    }
}
