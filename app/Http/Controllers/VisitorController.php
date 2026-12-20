<?php

namespace App\Http\Controllers;

use App\Models\DistributionCompany;
use App\Models\Province;
use App\Models\User;
use App\Models\Visitor;
use App\Services\VisitorLoginIdentity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VisitorController extends Controller
{
    private function allowedCompanies(): Builder
    {
        $user = auth()->user();
        abort_unless($user->isSystemAdmin() || $user->isCompanyAdmin(), 403);

        return DistributionCompany::query()->when(
            $user->isCompanyAdmin(),
            fn (Builder $query) => $query->whereIn(
                'id',
                $user->distributionCompanies()->select('distribution_companies.id')
            )
        );
    }

    private function visitorQuery(): Builder
    {
        return Visitor::query()
            ->with(['distributionCompany:id,name', 'province:id,name'])
            ->when(
                auth()->user()->isCompanyAdmin(),
                fn (Builder $query) => $query->whereIn(
                    'distribution_company_id',
                    auth()->user()->distributionCompanies()->select('distribution_companies.id')
                )
            );
    }

    public function index(Request $request)
    {
        $companies = $this->allowedCompanies()->orderBy('name')->get(['id', 'code', 'name', 'is_active']);
        $query = $this->visitorQuery();

        if ($request->filled('q')) {
            $term = trim($request->string('q')->toString());
            $query->where(fn (Builder $builder) => $builder
                ->where('visitor_code', 'like', "%{$term}%")
                ->orWhere('first_name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%"));
        }

        if ($request->filled('distribution_company_id')) {
            $id = (int) $request->input('distribution_company_id');
            abort_unless($companies->contains('id', $id), 403);
            $query->where('distribution_company_id', $id);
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
        $provinces = Province::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);

        return view('visitors.index', compact('visitors', 'companies', 'provinces'));
    }

    public function downloadImportSample()
    {
        $csv = "\xEF\xBB\xBF"
            ."کد شرکت پخش,نام استان,کد ویزیتور,نام,نام خانوادگی,کد ملی,شماره موبایل\r\n"
            ."DIST001,تهران,370,علی,رضایی,1234567890,09123456789\r\n";

        return response()->streamDownload(
            static fn () => print($csv),
            'visitors-import-sample.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:csv,txt'],
        ]);

        $companies = $this->allowedCompanies()->get()->keyBy(
            fn (DistributionCompany $company) => mb_strtolower(trim($company->code))
        );
        $provinces = Province::query()->where('is_active', true)->get()->keyBy(
            fn (Province $province) => mb_strtolower(trim($province->name))
        );

        $handle = fopen($request->file('file')->getRealPath(), 'rb');
        if (! $handle) {
            throw ValidationException::withMessages(['file' => 'خواندن فایل امکان‌پذیر نیست.']);
        }

        $header = fgetcsv($handle);
        if (isset($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        }

        $expected = ['کد شرکت پخش', 'نام استان', 'کد ویزیتور', 'نام', 'نام خانوادگی', 'کد ملی', 'شماره موبایل'];
        if ($header !== $expected) {
            fclose($handle);
            throw ValidationException::withMessages([
                'file' => 'ساختار ستون‌های فایل با قالب نمونه مطابقت ندارد. لطفاً قالب جدید را دانلود کنید.',
            ]);
        }

        $rows = [];
        $errors = [];
        $seenCodes = [];
        $seenMobiles = [];
        $line = 1;

        while (($values = fgetcsv($handle)) !== false) {
            $line++;
            if (count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $values = array_pad($values, count($expected), '');
            [$companyCode, $provinceName, $visitorCode, $firstName, $lastName, $nationalId, $mobile] =
                array_map(fn ($value) => trim((string) $value), array_slice($values, 0, count($expected)));

            $companyCode = mb_strtolower($companyCode);
            $provinceName = mb_strtolower($provinceName);
            $nationalId = VisitorLoginIdentity::digits($nationalId);
            $mobile = VisitorLoginIdentity::mobile($mobile);

            $company = $companies->get($companyCode);
            $province = $provinceName !== '' ? $provinces->get($provinceName) : null;
            $rowErrors = [];

            if (! $company) {
                $rowErrors[] = 'کد شرکت پخش نامعتبر یا خارج از محدوده دسترسی است.';
            }
            if ($provinceName !== '' && ! $province) {
                $rowErrors[] = 'نام استان معتبر یا فعال نیست.';
            }
            if ($visitorCode === '' || ! preg_match('/^[A-Za-z0-9._-]{1,50}$/', $visitorCode)) {
                $rowErrors[] = 'کد ویزیتور خالی یا نامعتبر است.';
            }
            if ($firstName === '' || mb_strlen($firstName) > 100) {
                $rowErrors[] = 'نام الزامی است و حداکثر ۱۰۰ نویسه دارد.';
            }
            if ($lastName === '' || mb_strlen($lastName) > 100) {
                $rowErrors[] = 'نام خانوادگی الزامی است و حداکثر ۱۰۰ نویسه دارد.';
            }
            if (! preg_match('/^[0-9]{10}$/', $nationalId)) {
                $rowErrors[] = 'کد ملی باید ۱۰ رقم باشد.';
            }
            if (! preg_match('/^09[0-9]{9}$/', $mobile)) {
                $rowErrors[] = 'شماره موبایل باید ۱۱ رقم و با 09 شروع شود.';
            }

            if ($company && $visitorCode !== '') {
                $codeKey = $company->id.':'.mb_strtolower($visitorCode);
                if (isset($seenCodes[$codeKey]) || Visitor::query()
                    ->where('distribution_company_id', $company->id)
                    ->where('visitor_code', $visitorCode)
                    ->exists()) {
                    $rowErrors[] = 'کد ویزیتور در این شرکت پخش تکراری است.';
                }
                $seenCodes[$codeKey] = true;
            }

            if (preg_match('/^09[0-9]{9}$/', $mobile)) {
                $mobileHash = VisitorLoginIdentity::hash($mobile);
                if (isset($seenMobiles[$mobileHash]) || Visitor::query()
                    ->where('mobile_login_hash', $mobileHash)
                    ->whereNull('deleted_at')
                    ->exists()) {
                    $rowErrors[] = 'شماره موبایل قبلاً برای ویزیتور دیگری ثبت شده است.';
                }
                $seenMobiles[$mobileHash] = true;
            }

            if ($rowErrors !== []) {
                $errors["row_{$line}"] = "ردیف {$line}: ".implode(' ', $rowErrors);
                continue;
            }

            $rows[] = [
                'distribution_company_id' => $company->id,
                'province_id' => $province?->id,
                'visitor_code' => $visitorCode,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'national_id' => $nationalId,
                'mobile_number' => $mobile,
                'mobile_login_hash' => VisitorLoginIdentity::hash($mobile),
                'is_active' => true,
            ];

            if (count($rows) > 5000) {
                $errors['file'][] = 'حداکثر ۵۰۰۰ ردیف در هر بارگذاری مجاز است.';
                break;
            }
        }

        fclose($handle);

        if ($rows === [] && $errors === []) {
            $errors['file'][] = 'فایل هیچ ردیف اطلاعاتی ندارد.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as $data) {
                $visitor = Visitor::create($data);
                $visitor->user()->create([
                    'name' => trim($visitor->first_name.' '.$visitor->last_name),
                    'email' => null,
                    'password' => $visitor->national_id,
                    'role' => User::ROLE_VISITOR,
                    'is_active' => true,
                ]);
            }
        }, 3);

        return back()->with('success', count($rows).' ویزیتور با موفقیت ثبت شد و حساب ورود آن‌ها ایجاد شد.');
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request, $this->allowedCompanies());
        $this->ensureActiveProvince($data['province_id'] ?? null);

        DB::transaction(function () use ($data) {
            $data['mobile_login_hash'] = VisitorLoginIdentity::hash($data['mobile_number']);
            $visitor = Visitor::create($data);
            $this->syncAccount($visitor);
        });

        return back()->with('success', 'ویزیتور و حساب ورود او ایجاد شد.');
    }

    public function update(Request $request, Visitor $visitor)
    {
        $this->ensureVisitorAccess($visitor);
        $data = $this->validatedData($request, $this->allowedCompanies(), $visitor);
        $this->ensureActiveProvince($data['province_id'] ?? null, $visitor);

        DB::transaction(function () use ($visitor, $data) {
            $data['mobile_login_hash'] = VisitorLoginIdentity::hash($data['mobile_number']);
            $visitor->update($data);
            $this->syncAccount($visitor->fresh());
        });

        return back()->with('success', 'اطلاعات و حساب ورود ویزیتور به‌روزرسانی شد.');
    }

    public function toggleStatus(Visitor $visitor)
    {
        $this->ensureVisitorAccess($visitor);

        DB::transaction(function () use ($visitor) {
            $visitor->update(['is_active' => ! $visitor->is_active]);
            $visitor->user()->update(['is_active' => $visitor->is_active]);
        });

        return back()->with('success', $visitor->is_active ? 'ویزیتور فعال شد.' : 'ویزیتور غیرفعال شد؛ سوابق حفظ شدند.');
    }

    private function syncAccount(Visitor $visitor): void
    {
        $active = $visitor->getRawOriginal('is_active');
        $active = $active === null ? true : (bool) $active;
        $attributes = [
            'name' => trim($visitor->first_name.' '.$visitor->last_name),
            'email' => null,
            'password' => $visitor->national_id,
            'role' => User::ROLE_VISITOR,
            'is_active' => $active,
        ];

        $user = $visitor->user()->first();
        $user ? $user->update($attributes) : $visitor->user()->create($attributes);
    }

    private function validatedData(Request $request, Builder $companies, ?Visitor $visitor = null): array
    {
        $request->merge([
            'national_id' => VisitorLoginIdentity::digits((string) $request->input('national_id')),
            'mobile_number' => VisitorLoginIdentity::mobile((string) $request->input('mobile_number')),
        ]);
        $request->merge([
            'mobile_login_hash' => VisitorLoginIdentity::hash((string) $request->input('mobile_number')),
        ]);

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
            'national_id' => ['required', 'string', 'regex:/^[0-9]{10}$/'],
            'mobile_number' => ['required', 'string', 'regex:/^09[0-9]{9}$/'],
            'mobile_login_hash' => [
                'required',
                Rule::unique('visitors', 'mobile_login_hash')
                    ->where(fn ($query) => $query->whereNull('deleted_at'))
                    ->ignore($visitor?->id),
            ],
        ], [
            'distribution_company_id.in' => 'شرکت پخش در محدوده دسترسی نیست.',
            'visitor_code.unique' => 'کد ویزیتور در این شرکت تکراری است.',
            'national_id.regex' => 'کد ملی باید ۱۰ رقم باشد.',
            'mobile_number.regex' => 'شماره موبایل باید ۱۱ رقم و با 09 شروع شود.',
            'mobile_login_hash.unique' => 'این شماره موبایل قبلاً ثبت شده است.',
        ]);
    }

    private function ensureActiveProvince(?int $id, ?Visitor $visitor = null): void
    {
        if (! $id) {
            return;
        }

        $province = Province::findOrFail($id);
        abort_unless($province->is_active || $visitor?->province_id === $province->id, 422, 'استان غیرفعال است.');
    }

    private function ensureVisitorAccess(Visitor $visitor): void
    {
        if (auth()->user()->isCompanyAdmin()) {
            abort_unless(auth()->user()->distributionCompanies()->whereKey($visitor->distribution_company_id)->exists(), 403);
        } else {
            abort_unless(auth()->user()->isSystemAdmin(), 403);
        }
    }
}
