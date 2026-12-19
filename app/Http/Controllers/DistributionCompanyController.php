<?php

namespace App\\Http\\Controllers;

use App\\Models\\DistributionCompany;
use Illuminate\\Http\\Request;
use Illuminate\\Validation\\Rule;

class DistributionCompanyController extends Controller
{
    private function authorizeManagement(): void
    {
        abort_unless(auth()->user()->isSystemAdmin(), 403, 'فقط مدیر کل سامانه مجاز به مدیریت شرکت‌های پخش است.');
    }

    public function index()
    {
        $this->authorizeManagement();

        $companies = DistributionCompany::query()
            ->withCount(['visitors', 'users'])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('distribution-companies.index', compact('companies'));
    }

    public function store(Request $request)
    {
        $this->authorizeManagement();

        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:distribution_companies,code'],
            'name' => ['required', 'string', 'max:150', 'unique:distribution_companies,name'],
        ], [
            'code.regex' => 'کد شرکت فقط می‌تواند شامل حروف انگلیسی، عدد، نقطه، خط تیره و زیرخط باشد.',
            'code.unique' => 'این کد شرکت قبلاً ثبت شده است.',
            'name.unique' => 'شرکتی با این نام قبلاً ثبت شده است.',
        ]);

        DistributionCompany::create($data);

        return redirect()->route('distribution-companies.index')->with('success', 'شرکت پخش با موفقیت ثبت شد.');
    }

    public function update(Request $request, DistributionCompany $distributionCompany)
    {
        $this->authorizeManagement();

        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('distribution_companies', 'code')->ignore($distributionCompany->id)],
            'name' => ['required', 'string', 'max:150', Rule::unique('distribution_companies', 'name')->ignore($distributionCompany->id)],
        ], [
            'code.regex' => 'کد شرکت فقط می‌تواند شامل حروف انگلیسی، عدد، نقطه، خط تیره و زیرخط باشد.',
            'code.unique' => 'این کد شرکت قبلاً ثبت شده است.',
            'name.unique' => 'شرکتی با این نام قبلاً ثبت شده است.',
        ]);

        $distributionCompany->update($data);

        return redirect()->route('distribution-companies.index')->with('success', 'اطلاعات شرکت پخش به‌روزرسانی شد.');
    }

    public function toggleStatus(DistributionCompany $distributionCompany)
    {
        $this->authorizeManagement();

        $distributionCompany->update(['is_active' => ! $distributionCompany->is_active]);

        $message = $distributionCompany->is_active
            ? 'شرکت پخش فعال شد.'
            : 'شرکت پخش غیرفعال شد. سوابق و اطلاعات آن حذف نشده‌اند.';

        return redirect()->route('distribution-companies.index')->with('success', $message);
    }
}
