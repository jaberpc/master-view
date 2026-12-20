<?php

namespace App\Http\Controllers;

use App\Models\DistributionCompany;
use App\Models\Province;
use App\Models\Visitor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VisitorController extends Controller
{
    private function allowedCompanies(): Builder
    {
        $user = auth()->user();
        abort_unless($user->isSystemAdmin() || $user->isCompanyAdmin(), 403, 'دسترسی به مدیریت ویزیتورها مجاز نیست.');

        return DistributionCompany::query()
            ->when($user->isCompanyAdmin(), fn (Builder $query) => $query->whereIn(
                'id',
                $user->distributionCompanies()->select('distribution_companies.id')
            ));
    }

    private function visitorQuery(): Builder
    {
        return Visitor::query()
            ->with(['distributionCompany:id,name', 'province:id,name'])
            ->when(auth()->user()->isCompanyAdmin(), fn (Builder $query) => $query->whereIn(
                'distribution_company_id',
                auth()->user()->distributionCompanies()->select('distribution_companies.id')
            ));
    }

    public function index(Request $request)
    {
        $companies = $this->allowedCompanies()->orderBy('name')->get(['id', 'name', 'is_active']);
        $query = $this->visitorQuery();

        if ($request->filled('q')) {
            $term = trim($request->string('q')->toString());
            $query->where(function (Builder $builder) use ($term) {
                $builder->where('visitor_code', 'like', "%{$term}%")
                    ->orWhere('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%");
            });
        }

        if ($request->filled('distribution_company_id')) {
            $companyId = (int) $request->input('distribution_company_id');
            abort_unless($companies->contains('id', $companyId), 403);
            $query->where('distribution_company_id', $companyId);
        }

        if ($request->filled('province_id')) {
            $query->where('province_id', (int) $request->input('province_id'));
        }

        if ($request->input('status') === 'active') {
            $query->where('is_active', true);
        } elseif ($request->input('status') === 'inactive') {
            $query->where('is_active', false);
        }

        $visitors = $query->orderBy('last_name')->orderBy('first_name')->paginate(25)->withQueryString();
        $provinces = Province::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);

        return view('visitors.index', compact('visitors', 'companies', 'provinces'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request, $this->allowedCompanies());
        $this->ensureActiveProvince($data['province_id'] ?? null);

        Visitor::create($data);

        return redirect()->route('visitors.index')->with('success', 'ویزیتور با موفقیت ثبت شد.');
    }

    public function update(Request $request, Visitor $visitor)
    {
        $this->ensureVisitorAccess($visitor);
        $data = $this->validatedData($request, $this->allowedCompanies(), $visitor);
        $this->ensureActiveProvince($data['province_id'] ?? null, $visitor);

        $visitor->update($data);

        return redirect()->route('visitors.index')->with('success', 'اطلاعات ویزیتور به‌روزرسانی شد.');
    }

    public function toggleStatus(Visitor $visitor)
    {
        $this->ensureVisitorAccess($visitor);
        $visitor->update(['is_active' => ! $visitor->is_active]);

        return redirect()->route('visitors.index')->with(
            'success',
            $visitor->is_active ? 'ویزیتور فعال شد.' : 'ویزیتور غیرفعال شد؛ سوابق فروش حفظ شده‌اند.'
        );
    }

    private function validatedData(Request $request, Builder $companies, ?Visitor $visitor = null): array
    {
        $companyIds = $companies->pluck('id')->all();

        return $request->validate([
            'distribution_company_id' => ['required', 'integer', Rule::in($companyIds)],
            'province_id' => ['nullable', 'integer', 'exists:provinces,id'],
            'visitor_code' => [
                'required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('visitors', 'visitor_code')
                    ->where(fn ($query) => $query->where('distribution_company_id', $request->input('distribution_company_id')))
                    ->ignore($visitor?->id),
            ],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'national_id' => ['nullable', 'string', 'regex:/^[0-9۰-۹]{10}$/'],
            'mobile_number' => ['nullable', 'string', 'regex:/^09[0-9]{9}$/'],
        ], [
            'distribution_company_id.in' => 'شرکت پخش انتخاب‌شده در محدوده دسترسی شما نیست.',
            'visitor_code.regex' => 'کد ویزیتور فقط می‌تواند شامل حروف انگلیسی، عدد، نقطه، خط تیره و زیرخط باشد.',
            'visitor_code.unique' => 'این کد ویزیتور در شرکت پخش انتخاب‌شده قبلاً ثبت شده است.',
            'national_id.regex' => 'کد ملی باید ۱۰ رقم باشد.',
            'mobile_number.regex' => 'شماره موبایل باید با 09 و به‌صورت ۱۱ رقمی وارد شود.',
        ]);
    }

    private function ensureActiveProvince(?int $provinceId, ?Visitor $visitor = null): void
    {
        if (!$provinceId) {
            return;
        }

        $province = Province::findOrFail($provinceId);
        abort_unless($province->is_active || $visitor?->province_id === $province->id, 422, 'استان انتخاب‌شده غیرفعال است.');
    }

    private function ensureVisitorAccess(Visitor $visitor): void
    {
        if (auth()->user()->isCompanyAdmin()) {
            abort_unless(
                auth()->user()->distributionCompanies()->whereKey($visitor->distribution_company_id)->exists(),
                403
            );
        } else {
            abort_unless(auth()->user()->isSystemAdmin(), 403);
        }
    }
}
