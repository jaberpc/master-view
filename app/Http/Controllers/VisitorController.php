<?php

namespace App\Http\Controllers;

use App\Models\DistributionCompany;
use App\Models\Province;
use App\Models\User;
use App\Models\Visitor;
use App\Services\VisitorLoginIdentity;
use App\Services\VisitorImportSpreadsheetParser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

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
            ->with(['distributionCompany:id,name', 'province:id,name', 'user:id,visitor_id,last_login_at'])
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
            $query->where(function (Builder $builder) use ($term) {
                $builder->where('visitor_code', 'like', "%{$term}%")
                    ->orWhere('report_visitor_code', 'like', "%{$term}%")
                    ->orWhere('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhereHas('distributionCompany', fn (Builder $company) => $company->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('province', fn (Builder $province) => $province->where('name', 'like', "%{$term}%"));
            });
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

        $perPage = (int) $request->input('per_page', 25);
        if (! in_array($perPage, [25, 50, 100, 200], true)) {
            $perPage = 25;
        }

        $sortOptions = [
            'name' => ['last_name', 'asc'],
            'visitor_code' => ['visitor_code', 'asc'],
            'report_visitor_code' => ['report_visitor_code', 'asc'],
            'created_at' => ['created_at', 'desc'],
        ];
        $sort = (string) $request->input('sort', 'name');
        [$sortColumn, $defaultDirection] = $sortOptions[$sort] ?? $sortOptions['name'];
        $direction = $request->input('direction') === 'desc' ? 'desc' : $defaultDirection;

        $visitors = $query->orderBy($sortColumn, $direction)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
        $provinces = Province::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);

        return view('visitors.index', compact('visitors', 'companies', 'provinces'));
    }


    public function export(Request $request)
    {
        $query = $this->visitorQuery()->with('user:id,visitor_id,last_login_at');
        if ($request->filled('q')) {
            $term = trim($request->string('q')->toString());
            $query->where(function (Builder $builder) use ($term) {
                $builder->where('visitor_code', 'like', "%{$term}%")
                    ->orWhere('report_visitor_code', 'like', "%{$term}%")
                    ->orWhere('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhereHas('distributionCompany', fn (Builder $company) => $company->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('province', fn (Builder $province) => $province->where('name', 'like', "%{$term}%"));
            });
        }
        if ($request->filled('distribution_company_id')) {
            $id = (int) $request->input('distribution_company_id');
            abort_unless($this->allowedCompanies()->whereKey($id)->exists(), 403);
            $query->where('distribution_company_id', $id);
        }
        if ($request->filled('province_id')) $query->where('province_id', (int) $request->input('province_id'));
        if ($request->input('status') === 'active') $query->where('is_active', true);
        elseif ($request->input('status') === 'inactive') $query->where('is_active', false);

        $visitors = $query->orderBy('last_name')->orderBy('first_name')->get();
        $headers = ['کد پرسنلی ویزیتور','کد ویزیتور گزارش','نام','نام خانوادگی','شرکت پخش','استان','شماره موبایل','وضعیت','آخرین ورود'];
        $formatJalaliDateTime = static function ($date): string {
            if (! $date) {
                return 'هرگز وارد نشده';
            }

                        $formatter = new \IntlDateFormatter(
                'fa_IR@calendar=persian',
                \IntlDateFormatter::NONE,
                \IntlDateFormatter::NONE,
                'Asia/Tehran',
                \IntlDateFormatter::TRADITIONAL,
                'yyyy/MM/dd HH:mm:ss'
            );

            return $formatter->format($date->copy()->setTimezone('Asia/Tehran')) ?: '—';
        };
        $rows = $visitors->map(fn (Visitor $v) => [
            $v->visitor_code, $v->report_visitor_code, $v->first_name, $v->last_name,
            $v->distributionCompany?->name, $v->province?->name, $v->mobile_number,
            $v->is_active ? 'فعال' : 'غیرفعال',
            $formatJalaliDateTime($v->user?->last_login_at),
        ])->all();

        if (!class_exists(\ZipArchive::class)) {
            $csv = "\xEF\xBB\xBF";
            foreach (array_merge([$headers], $rows) as $row) {
                $csv .= implode(',', array_map(fn ($value) => '"' . str_replace('"', '""', (string) ($value ?? '')) . '"', $row)) . "\r\n";
            }
            return response()->streamDownload(static fn () => print($csv), 'visitors.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $path = tempnam(sys_get_temp_dir(), 'visitors-export-');
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="فهرست ویزیتورها" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $xmlRows = '';
        foreach (array_merge([$headers], $rows) as $ri => $row) {
            $cells = '';
            foreach ($row as $ci => $value) {
                $n = $ci + 1; $col = '';
                while ($n > 0) { $rem = ($n - 1) % 26; $col = chr(65 + $rem) . $col; $n = intdiv($n - 1, 26); }
                $safe = htmlspecialchars((string) ($value ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $cells .= '<c r="' . $col . ($ri + 1) . '" t="inlineStr"><is><t>' . $safe . '</t></is></c>';
            }
            $xmlRows .= '<row r="' . ($ri + 1) . '">' . $cells . '</row>';
        }
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><sheetData>' . $xmlRows . '</sheetData></worksheet>');
        $zip->close();
        return response()->download($path, 'visitors.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
    }

    public function downloadImportSample()
    {
        $headers = ['کد شرکت پخش', 'نام استان', 'کد پرسنلی ویزیتور', 'کد ویزیتور در گزارش', 'نام', 'نام خانوادگی', 'کد ملی', 'شماره موبایل'];
        $sample = ['DIST001', 'تهران', '370', '662', 'علی', 'رضایی', '', ''];

        if (! class_exists(\ZipArchive::class)) {
            $csv = "\xEF\xBB\xBF".implode(',', $headers)."\r\n".implode(',', $sample)."\r\n";
            return response()->streamDownload(static fn () => print($csv), 'visitors-import-sample.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $path = tempnam(sys_get_temp_dir(), 'visitor-template-');
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="ورود ویزیتورها" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $xmlRows = '';
        foreach ([$headers, $sample] as $rowIndex => $row) {
            $cells = '';
            foreach ($row as $columnIndex => $value) {
                $column = '';
                $number = $columnIndex + 1;
                while ($number > 0) {
                    $remainder = ($number - 1) % 26;
                    $column = chr(65 + $remainder).$column;
                    $number = intdiv($number - 1, 26);
                }
                $style = '';
                $escaped = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $cells .= '<c r="'.$column.($rowIndex + 1).'" t="inlineStr"'.$style.'><is><t>'.$escaped.'</t></is></c>';
            }
            $xmlRows .= '<row r="'.($rowIndex + 1).'">'.$cells.'</row>';
        }
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><sheetData>'.$xmlRows.'</sheetData></worksheet>');
        $zip->close();

        return response()->download($path, 'visitors-import-sample.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function import(Request $request)
    {
        abort_unless(auth()->user()->isSystemAdmin(), 403, 'فقط مدیر سیستم مجاز به بارگذاری اطلاعات ویزیتورها است.');
        $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:xlsx,csv,txt'],
        ]);

        $matrix = app(VisitorImportSpreadsheetParser::class)->parse(
            $request->file('file')->getRealPath(),
            $request->file('file')->getClientOriginalExtension()
        );

        if (count($matrix) < 2) {
            throw ValidationException::withMessages(['file' => 'فایل باید شامل عنوان ستون‌ها و حداقل یک ردیف اطلاعات باشد.']);
        }

        $companies = $this->allowedCompanies()->get()->keyBy(
            fn (DistributionCompany $company) => mb_strtolower(trim($company->code))
        );
        $provinces = Province::query()->where('is_active', true)->get()->keyBy(
            fn (Province $province) => mb_strtolower(trim($province->name))
        );

        $header = array_map(fn ($value) => trim((string) $value), $matrix[0]);
        $expected = ['کد شرکت پخش', 'نام استان', 'کد پرسنلی ویزیتور', 'کد ویزیتور در گزارش', 'نام', 'نام خانوادگی', 'کد ملی', 'شماره موبایل'];
        if ($header !== $expected) {
            throw ValidationException::withMessages([
                'file' => 'ساختار ستون‌های فایل با قالب جدید مطابقت ندارد. لطفاً فایل نمونه جدید را دانلود کنید.',
            ]);
        }

        $rows = [];
        $errors = [];
        $seenCodes = [];
        $seenReportCodes = [];
        $seenMobiles = [];
        $seenNationalIds = [];

        foreach (array_slice($matrix, 1) as $index => $values) {
            $line = $index + 2;
            if (count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $values = array_pad($values, count($expected), '');
            [$companyCode, $provinceName, $visitorCode, $reportVisitorCode, $firstName, $lastName, $nationalId, $mobile] =
                array_map(fn ($value) => trim((string) $value), array_slice($values, 0, count($expected)));

            $companyCode = mb_strtolower($companyCode);
            $provinceName = mb_strtolower($provinceName);
            $reportVisitorCode = $this->normalizeReportVisitorCode($reportVisitorCode);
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
                $rowErrors[] = 'کد پرسنلی ویزیتور خالی یا نامعتبر است.';
            }
            if ($reportVisitorCode === '' || ! preg_match('/^[\p{L}\p{N}._ -]{1,50}$/u', $reportVisitorCode)) {
                $rowErrors[] = 'کد ویزیتور در گزارش خالی یا نامعتبر است.';
            }
            if ($firstName === '' || mb_strlen($firstName) > 100) {
                $rowErrors[] = 'نام الزامی است و حداکثر ۱۰۰ نویسه دارد.';
            }
            if ($lastName === '' || mb_strlen($lastName) > 100) {
                $rowErrors[] = 'نام خانوادگی الزامی است و حداکثر ۱۰۰ نویسه دارد.';
            }
            if ($nationalId !== '' && ! preg_match('/^[0-9]{10}$/', $nationalId)) {
                $rowErrors[] = 'در صورت ورود کد ملی، باید ۱۰ رقم باشد.';
            }
            if ($mobile !== '' && ! preg_match('/^09[0-9]{9}$/', $mobile)) {
                $rowErrors[] = 'در صورت ورود شماره موبایل، باید ۱۱ رقم و با 09 شروع شود.';
            }

            if ($company) {
                $codeKey = $company->id.':'.mb_strtolower($visitorCode);
                if (isset($seenCodes[$codeKey]) || Visitor::query()
                    ->where('distribution_company_id', $company->id)
                    ->where('visitor_code', $visitorCode)
                    ->exists()) {
                    $rowErrors[] = 'کد پرسنلی ویزیتور در این شرکت پخش تکراری است.';
                }
                $seenCodes[$codeKey] = true;

                $reportKey = $company->id.':'.mb_strtolower($reportVisitorCode);
                if (isset($seenReportCodes[$reportKey]) || Visitor::query()
                    ->where('distribution_company_id', $company->id)
                    ->where('report_visitor_code', $reportVisitorCode)
                    ->exists()) {
                    $rowErrors[] = 'کد ویزیتور در گزارش برای این شرکت پخش تکراری است.';
                }
                $seenReportCodes[$reportKey] = true;
            }

            if ($nationalId !== '' && preg_match('/^[0-9]{10}$/', $nationalId)) {
                $nationalIdHash = VisitorLoginIdentity::nationalIdHash($nationalId);
                if (isset($seenNationalIds[$nationalIdHash]) || Visitor::query()
                    ->where('national_id_login_hash', $nationalIdHash)
                    ->whereNull('deleted_at')
                    ->exists()) {
                    $rowErrors[] = 'کد ملی قبلاً برای ویزیتور دیگری ثبت شده است.';
                }
                $seenNationalIds[$nationalIdHash] = true;
            }

            if ($mobile !== '' && preg_match('/^09[0-9]{9}$/', $mobile)) {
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
                'report_visitor_code' => $reportVisitorCode,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'national_id' => $nationalId !== '' ? $nationalId : null,
                'mobile_number' => $mobile !== '' ? $mobile : null,
                'mobile_login_hash' => $mobile !== '' ? VisitorLoginIdentity::hash($mobile) : null,
                'national_id_login_hash' => $nationalId !== '' ? VisitorLoginIdentity::nationalIdHash($nationalId) : null,
                'is_active' => true,
            ];

            if (count($rows) > 5000) {
                $errors['file'][] = 'حداکثر ۵۰۰۰ ردیف در هر بارگذاری مجاز است.';
                break;
            }
        }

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
                    'password' => Str::random(48),
                    'role' => User::ROLE_VISITOR,
                    'is_active' => true,
                ]);
            }
        }, 3);

        return back()->with('success', count($rows).' ویزیتور با موفقیت ثبت شد و حساب ورود آن‌ها ایجاد شد.');
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->isSystemAdmin(), 403, 'فقط مدیر سیستم مجاز به ایجاد ویزیتور است.');
        $data = $this->validatedData($request, $this->allowedCompanies());
        $this->ensureActiveProvince($data['province_id'] ?? null);

        DB::transaction(function () use ($data) {
            $data['mobile_login_hash'] = filled($data['mobile_number'] ?? null) ? VisitorLoginIdentity::hash($data['mobile_number']) : null;
            $data['national_id_login_hash'] = filled($data['national_id'] ?? null) ? VisitorLoginIdentity::nationalIdHash($data['national_id']) : null;
            $visitor = Visitor::create($data);
            $this->syncAccount($visitor, true);
        });

        return back()->with('success', 'ویزیتور و حساب ورود او ایجاد شد.');
    }

    public function update(Request $request, Visitor $visitor)
    {
        abort_unless(auth()->user()->isSystemAdmin(), 403, 'فقط مدیر سیستم مجاز به ویرایش ویزیتور است.');
        $this->ensureVisitorAccess($visitor);
        $data = $this->validatedData($request, $this->allowedCompanies(), $visitor);
        $this->ensureActiveProvince($data['province_id'] ?? null, $visitor);

        DB::transaction(function () use ($visitor, $data) {
            $data['mobile_login_hash'] = filled($data['mobile_number'] ?? null) ? VisitorLoginIdentity::hash($data['mobile_number']) : null;
            $data['national_id_login_hash'] = filled($data['national_id'] ?? null) ? VisitorLoginIdentity::nationalIdHash($data['national_id']) : null;
            $visitor->update($data);
            $this->syncAccount($visitor->fresh());
        });

        return back()->with('success', 'اطلاعات و حساب ورود ویزیتور به‌روزرسانی شد.');
    }

    public function destroy(Visitor $visitor)
    {
        abort_unless(auth()->user()->isSystemAdmin(), 403, 'فقط مدیر سیستم مجاز به غیرفعال‌سازی ویزیتور است.');
        $this->ensureVisitorAccess($visitor);

        DB::transaction(function () use ($visitor) {
            // Soft-delete the visitor and deactivate the associated account; retain sales records.
            $visitor->user()->update(['is_active' => false]);
            $visitor->forceFill(['is_active' => false, 'deleted_at' => now()])->save();
        });

        return back()->with('success', 'ویزیتور به‌صورت نرم حذف شد؛ حساب ورود غیرفعال و سوابق فروش حفظ شدند.');
    }

    public function toggleStatus(Visitor $visitor)
    {
        abort_unless(auth()->user()->isSystemAdmin(), 403, 'فقط مدیر سیستم مجاز به تغییر وضعیت ویزیتور است.');
        $this->ensureVisitorAccess($visitor);

        DB::transaction(function () use ($visitor) {
            $visitor->update(['is_active' => ! $visitor->is_active]);
            $visitor->user()->update(['is_active' => $visitor->is_active]);
        });

        return back()->with('success', $visitor->is_active ? 'ویزیتور فعال شد.' : 'ویزیتور غیرفعال شد؛ سوابق حفظ شدند.');
    }

    private function syncAccount(Visitor $visitor, bool $setInitialPassword = false): void
    {
        $active = $visitor->getRawOriginal('is_active');
        $active = $active === null ? true : (bool) $active;
        $attributes = [
            'name' => trim($visitor->first_name.' '.$visitor->last_name),
            'email' => null,
            'role' => User::ROLE_VISITOR,
            'is_active' => $active,
        ];

        $user = $visitor->user()->first();

        if ($user) {
            if ($setInitialPassword) {
                $attributes['password'] = Str::random(48);
            }
            $user->update($attributes);
            return;
        }

        $attributes['password'] = Str::random(48);
        $visitor->user()->create($attributes);
    }

    private function validatedData(Request $request, Builder $companies, ?Visitor $visitor = null): array
    {
        $nationalIdInput = trim((string) $request->input('national_id', ''));
        $mobileInput = trim((string) $request->input('mobile_number', ''));
        if ($visitor) {
            $nationalIdInput = $nationalIdInput !== '' ? $nationalIdInput : (string) ($visitor->national_id ?? '');
            $mobileInput = $mobileInput !== '' ? $mobileInput : (string) ($visitor->mobile_number ?? '');
        }
        $nationalId = $nationalIdInput !== '' ? VisitorLoginIdentity::digits($nationalIdInput) : null;
        $mobile = $mobileInput !== '' ? VisitorLoginIdentity::mobile($mobileInput) : null;
        $request->merge([
            'national_id' => $nationalId,
            'mobile_number' => $mobile,
        ]);
        $request->merge([
            'mobile_login_hash' => $mobile ? VisitorLoginIdentity::hash($mobile) : null,
            'national_id_login_hash' => $nationalId ? VisitorLoginIdentity::nationalIdHash($nationalId) : null,
            'report_visitor_code' => $this->normalizeReportVisitorCode((string) $request->input('report_visitor_code')),
        ]);

        $companyIds = $companies->pluck('id')->all();

        return $request->validate([
            'distribution_company_id' => ['required', 'integer', Rule::in($companyIds)],
            'province_id' => ['nullable', 'integer', 'exists:provinces,id'],
            'report_visitor_code' => [
                'required', 'string', 'max:50', 'regex:/^[\p{L}\p{N}._ -]+$/u',
                Rule::unique('visitors', 'report_visitor_code')
                    ->where(fn ($query) => $query->where('distribution_company_id', $request->input('distribution_company_id')))
                    ->ignore($visitor?->id),
            ],
            'visitor_code' => [
                'required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('visitors', 'visitor_code')
                    ->where(fn ($query) => $query->where('distribution_company_id', $request->input('distribution_company_id')))
                    ->ignore($visitor?->id),
            ],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'national_id' => ['nullable', 'string', 'regex:/^[0-9]{10}$/'],
            'national_id_login_hash' => [
                'nullable',
                Rule::unique('visitors', 'national_id_login_hash')
                    ->where(fn ($query) => $query->whereNull('deleted_at'))
                    ->ignore($visitor?->id),
            ],
            'mobile_number' => ['nullable', 'string', 'regex:/^09[0-9]{9}$/'],
            'mobile_login_hash' => [
                'nullable',
                Rule::unique('visitors', 'mobile_login_hash')
                    ->where(fn ($query) => $query->whereNull('deleted_at'))
                    ->ignore($visitor?->id),
            ],
        ], [
            'distribution_company_id.in' => 'شرکت پخش در محدوده دسترسی نیست.',
            'visitor_code.unique' => 'کد پرسنلی ویزیتور در این شرکت تکراری است.',
            'report_visitor_code.unique' => 'کد ویزیتور گزارش در این شرکت تکراری است.',
            'national_id.regex' => 'کد ملی باید ۱۰ رقم باشد.',
            'mobile_number.regex' => 'شماره موبایل باید ۱۱ رقم و با 09 شروع شود.',
            'mobile_login_hash.unique' => 'این شماره موبایل قبلاً ثبت شده است.',
            'national_id_login_hash.unique' => 'این کد ملی قبلاً برای ویزیتور دیگری ثبت شده است.',
        ]);
    }

    private function normalizeReportVisitorCode(string $value): string
    {
        $value = str_replace(['ي', 'ك', '‌', 'ـ'], ['ی', 'ک', '', ''], mb_strtolower(trim($value)));
        return preg_replace('/\s+/u', ' ', $value) ?? $value;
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
