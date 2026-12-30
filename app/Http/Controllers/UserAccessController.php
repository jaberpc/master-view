<?php

namespace App\Http\Controllers;

use App\Models\DistributionCompany;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserAccessController extends Controller
{
    private function authorizeSystemAdmin(): void
    {
        abort_unless(auth()->user()?->isSystemAdmin(), 403, 'فقط مدیر سیستم مجاز به مدیریت کاربران مدیریتی است.');
    }

    public function index()
    {
        $this->authorizeSystemAdmin();

        $users = User::query()
            ->whereIn('role', [User::ROLE_SYSTEM_ADMIN, User::ROLE_COMPANY_ADMIN])
            ->with('distributionCompanies:id,name')
            ->orderByRaw("CASE WHEN role = 'system_admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        $companies = DistributionCompany::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('user-access.index', compact('users', 'companies'));
    }

    public function store(Request $request)
    {
        $this->authorizeSystemAdmin();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:255'],
            'distribution_company_ids' => ['required', 'array', 'min:1'],
            'distribution_company_ids.*' => ['required', 'integer', 'distinct', Rule::exists('distribution_companies', 'id')->where('is_active', true)],
        ], [
            'password.min' => 'رمز عبور باید حداقل ۱۲ نویسه داشته باشد.',
            'distribution_company_ids.min' => 'حداقل یک شرکت پخش انتخاب کنید.',
            'distribution_company_ids.*.exists' => 'یکی از شرکت‌های پخش انتخاب‌شده معتبر یا فعال نیست.',
        ]);

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => trim($data['name']),
                'email' => mb_strtolower(trim($data['email'])),
                'password' => $data['password'],
                'role' => User::ROLE_COMPANY_ADMIN,
                'is_active' => true,
            ]);
            $user->distributionCompanies()->sync(array_map('intval', $data['distribution_company_ids']));
        });

        return redirect()->route('user-access.index')->with('success', 'حساب کارشناس سایت ایجاد و به شرکت‌های انتخاب‌شده متصل شد.');
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeSystemAdmin();
        abort_unless($user->isCompanyAdmin(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:12', 'max:255'],
            'distribution_company_ids' => ['required', 'array', 'min:1'],
            'distribution_company_ids.*' => ['required', 'integer', 'distinct', Rule::exists('distribution_companies', 'id')->where('is_active', true)],
        ], [
            'password.min' => 'رمز عبور جدید باید حداقل ۱۲ نویسه داشته باشد.',
            'distribution_company_ids.min' => 'حداقل یک شرکت پخش انتخاب کنید.',
            'distribution_company_ids.*.exists' => 'یکی از شرکت‌های پخش انتخاب‌شده معتبر یا فعال نیست.',
        ]);

        DB::transaction(function () use ($data, $user) {
            $attributes = [
                'name' => trim($data['name']),
                'email' => mb_strtolower(trim($data['email'])),
            ];
            if (filled($data['password'] ?? null)) {
                $attributes['password'] = $data['password'];
            }
            $user->update($attributes);
            $user->distributionCompanies()->sync(array_map('intval', $data['distribution_company_ids']));
        });

        return redirect()->route('user-access.index')->with('success', 'اطلاعات و دسترسی شرکت‌های کارشناس سایت به‌روزرسانی شد.');
    }

    public function toggleStatus(User $user)
    {
        $this->authorizeSystemAdmin();
        abort_unless($user->isCompanyAdmin(), 404);

        $user->update(['is_active' => ! $user->is_active]);

        return redirect()->route('user-access.index')->with('success', $user->is_active ? 'حساب کارشناس سایت فعال شد.' : 'حساب کارشناس سایت غیرفعال شد.');
    }
}
