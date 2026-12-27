<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Visitor;
use App\Services\VisitorLoginIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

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

    public function storeVisitor(Request $request)
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $mobile = VisitorLoginIdentity::mobile($data['identifier']);
        $ok = false;
        if (preg_match('/^09[0-9]{9}$/', $mobile)) {
            $visitor = Visitor::where('mobile_login_hash', VisitorLoginIdentity::hash($mobile))
                ->where('is_active', true)->first();
            $user = $visitor?->user;
            if ($user && $user->isVisitor() && $user->is_active) {
                $ok = Auth::attempt(['id' => $user->id, 'password' => $data['password'], 'is_active' => true], $request->boolean('remember'));
            }
        }
        if (!$ok) {
            throw ValidationException::withMessages(['identifier' => 'شماره موبایل یا کد ملی صحیح نیست یا حساب غیرفعال است.']);
        }
        $user->forceFill(['last_login_at' => now()])->save();
        $request->session()->regenerate();
        return redirect()->intended(route('visitor.home'));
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
