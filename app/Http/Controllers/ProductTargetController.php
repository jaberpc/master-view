<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\DistributionCompany;
use App\Models\Product;
use App\Models\ProductTarget;
use App\Models\ProductTargetImport;
use App\Models\ProductTargetVisitor;
use App\Models\ProductTargetSale;
use App\Models\Visitor;
use App\Models\GeneralTarget;
use App\Services\ProductTargetSalesImporter;
use App\Services\ProductTargetSpreadsheetParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class ProductTargetController extends Controller
{
    private function companies()
    {
        $user = auth()->user();
        if ($user->isSystemAdmin()) {
            return DistributionCompany::query()->where('is_active', true);
        }
        if (! $user || $user->isVisitor()) {
            abort(403, 'حساب ویزیتور اجازه مدیریت تارگت را ندارد.');
        }

        // System administrators can access all active companies.
        // Every other non-visitor account is restricted to companies explicitly
        // assigned through distribution_company_user, including legacy admin roles.
        return $user->distributionCompanies()
            ->where('distribution_companies.is_active', true);
    }

    private function allowedCompanyIds(): array
    {
        return $this->companies()->pluck('distribution_companies.id')->all();
    }

    public function index(Request $request)
    {
        $companyIds = $this->allowedCompanyIds();
        $companies = DistributionCompany::query()->whereIn('id', $companyIds)->orderBy('name')->get();
        $brands = Brand::query()->where('is_active', true)->orderBy('name')->get();
        $products = Product::query()->with('brand')->where('is_active', true)->whereIn('distribution_company_id', $companyIds)->orderBy('name')->get();
        $targets = ProductTarget::query()
            ->with(['product.brand', 'distributionCompany', 'allocations', 'imports.sales'])
            ->whereIn('distribution_company_id', $companyIds)
            ->latest()
            ->get();

        foreach ($targets as $target) {
            if ($target->allocations->isNotEmpty()) {
                $target->target_quantity = $target->allocations->sum('target_quantity');
            }
            $target->cumulative_sales = $target->imports
                ->where('status', 'completed')
                ->sum(fn ($import) => $import->sales->sum('quantity'));
            $target->import_history = $target->imports->sortByDesc('id');
        }

        $generalTargets = GeneralTarget::query()->with(['brand', 'distributionCompany', 'allocations', 'imports.sales'])
            ->whereIn('distribution_company_id', $companyIds)->where('status', 'active')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim($request->string('q')->toString());
                $q->where(fn ($x) => $x->where('title', 'like', "%{$term}%")
                    ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', "%{$term}%")->orWhere('persian_name', 'like', "%{$term}%"))
                    ->orWhereHas('distributionCompany', fn ($c) => $c->where('name', 'like', "%{$term}%")));
            })->latest()->get();
        foreach ($generalTargets as $target) {
            $target->last_sales_imported_at = $target->imports->where('status', 'completed')->max('imported_at');
            $target->sales_total = $target->imports->where('status', 'completed')->sum(fn ($i) => $i->sales->sum('quantity'));
        }
        return view('product-targets.index', compact('companies', 'brands', 'products', 'targets', 'generalTargets'));
    }

    public function downloadAllocationTemplate(ProductTarget $target)
    {
        abort_unless($this->companies()->where('distribution_companies.id', (int) $target->distribution_company_id)->exists(), 403, 'این تارگت به شرکت پخش مجاز حساب شما متصل نیست.');
        abort_unless(! $target->is_active && ! $target->allocations()->exists(), 409, 'تخصیص این تارگت قبلاً ثبت شده است.');
        $visitors = Visitor::query()->where('distribution_company_id', $target->distribution_company_id)
            ->where('is_active', true)->whereNull('deleted_at')
            ->whereHas('user', fn ($q) => $q->where('is_active', true)->where('role', 'visitor'))
            ->with('province:id,name')->orderBy('visitor_code')
            ->get(['id', 'province_id', 'visitor_code', 'report_visitor_code', 'first_name', 'last_name']);
        $csv = "\xEF\xBB\xBF"."شناسه ویزیتور,کد پرسنلی ویزیتور,کد ویزیتور گزارش,نام و نام خانوادگی,استان,تعداد کارتن\r\n";
        foreach ($visitors as $visitor) {
            $fields = [$visitor->id, $visitor->visitor_code, $visitor->report_visitor_code,
                trim($visitor->first_name.' '.$visitor->last_name), $visitor->province?->name ?? '', ''];
            $csv .= implode(',', array_map(fn ($v) => '"'.str_replace('"', '""', (string) $v).'"', $fields))."\r\n";
        }
        return response()->streamDownload(static function () use ($csv) { echo $csv; },
            'product-target-'.$target->id.'-allocation.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function uploadAllocationFile(Request $request, ProductTarget $target, ProductTargetSpreadsheetParser $parser)
    {
        abort_unless($this->companies()->where('distribution_companies.id', (int) $target->distribution_company_id)->exists(), 403, 'این تارگت به شرکت پخش مجاز حساب شما متصل نیست.');
        abort_unless(! $target->is_active, 409, 'تخصیص این تارگت قبلاً نهایی شده است.');
        $request->validate(['file' => ['required', 'file', 'max:10240', 'extensions:xlsx,csv']], [
            'file.extensions' => 'فرمت فایل باید XLSX یا CSV باشد. فایل نمونه تخصیص تولیدشده توسط سامانه را بارگذاری کنید.',
            'file.max' => 'حجم فایل نباید بیشتر از ۱۰ مگابایت باشد.',
        ]);
        $file = $request->file('file');
        $rows = $parser->parse($file->getRealPath(), strtolower($file->getClientOriginalExtension()), 'carton');
        $validated = []; $errors = [];
        foreach ($rows as $i => $row) {
            $id = trim((string) ($row['visitor_code'] ?? ''));
            $qty = $row['quantity'] ?? null;
            if ($id === '' || ! ctype_digit($id) || ! is_numeric($qty) || ! is_finite((float) $qty) || (float) $qty <= 0) {
                $errors[] = 'ردیف '.($i + 2).': شناسه ویزیتور یا هدف کارتن نامعتبر است.'; continue;
            }
            if (isset($validated[$id])) { $errors[] = 'ردیف '.($i + 2).': ویزیتور تکراری است.'; continue; }
            $validated[$id] = (float) $qty;
        }
        if ($errors) throw ValidationException::withMessages(['file' => $errors]);
        if (! $validated) throw ValidationException::withMessages(['file' => 'فایل هیچ تخصیص معتبری ندارد.']);
        $visitors = Visitor::query()->where('distribution_company_id', $target->distribution_company_id)
            ->where('is_active', true)->whereNull('deleted_at')
            ->whereHas('user', fn ($q) => $q->where('is_active', true)->where('role', 'visitor'))
            ->whereIn('id', array_keys($validated))->get()->keyBy('id');
        $unknown = array_diff(array_keys($validated), $visitors->keys()->map(fn ($id) => (string) $id)->all());
        if ($unknown) throw ValidationException::withMessages(['file' => 'شناسه ویزیتور نامعتبر یا متعلق به شرکت دیگری است: '.implode('، ', $unknown)]);
        DB::transaction(function () use ($target, $validated, $file) {
            $locked = ProductTarget::query()->lockForUpdate()->findOrFail($target->id);
            abort_unless(! $locked->is_active && ! $locked->allocations()->exists(), 409);
            foreach ($validated as $visitorId => $quantity) {
                ProductTargetVisitor::create(['product_target_id' => $locked->id, 'visitor_id' => $visitorId, 'target_quantity' => $quantity]);
            }
            $locked->update(['is_active' => true]);
        }, 3);
        return back()->with('success', 'تخصیص اهداف تأیید شد و تارگت برای ویزیتورهای فایل فعال شد.');
    }

    public function downloadImportSample()
    {
        $csv = "\xEF\xBB\xBF"
            ."کد ویزیتور,کد کالا,کارتن خالص (کارتن)\r\n"
            .",,\r\n";

        return response()->streamDownload(
            static function () use ($csv) {
                echo $csv;
            },
            'product-target-sales-sample.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    public function store(Request $request)
    {
        $companyIds = $this->allowedCompanyIds();
        $data = $request->validate([
            'distribution_company_id' => ['required', 'integer', Rule::in($companyIds)],
            'product_id' => [
                'required',
                Rule::exists('products', 'id')->where(
                    fn ($query) => $query->where('distribution_company_id', $request->input('distribution_company_id'))
                        ->where('is_active', true)
                ),
            ],
            'title' => ['required', 'string', 'max:180'],
            'reward_amount' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);
        $data['target_quantity'] = 0;
        $data['is_active'] = false;
        $data['created_by'] = auth()->id();
        $target = ProductTarget::create($data);
        return back()->with('success', 'تارگت ایجاد شد؛ ابتدا فایل تخصیص اهداف ویزیتورها را دریافت و تکمیل کنید.')->with('allocation_target_id', $target->id);
    }

    public function import(
        Request $request,
        ProductTarget $target,
        ProductTargetSpreadsheetParser $parser,
        ProductTargetSalesImporter $importer
    ) {
        // Temporary, privacy-minimal diagnostics for the recurring upload 403.
        // If this entry is absent from laravel.log, the request was blocked before reaching this action.
        Log::info('product_target_sales_import.request_received', [
            'user_id' => auth()->id(),
            'target_id' => $target->getKey(),
            'company_id' => $target->distribution_company_id,
            'request_id' => $request->headers->get('X-Request-ID'),
        ]);

        $companyAllowed = $this->companies()
            ->whereKey($target->distribution_company_id)
            ->exists();

        Log::info('product_target_sales_import.authorization_checked', [
            'user_id' => auth()->id(),
            'target_id' => $target->getKey(),
            'company_id' => $target->distribution_company_id,
            'allowed' => $companyAllowed,
        ]);

        abort_unless($companyAllowed, 403, 'PRODUCT_TARGET_IMPORT_ACCESS_DENIED');

        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:1'],
            'files.*' => ['required', 'file', 'max:20480', 'extensions:xlsx,csv'],
        ], [
            'files.required' => 'حداقل یک فایل برای بارگذاری انتخاب کنید.',
            'files.array' => 'ساختار فایل‌های ارسالی معتبر نیست.',
            'files.min' => 'حداقل یک فایل برای بارگذاری انتخاب کنید.',
            'files.max' => 'برای هر تارگت فقط یک فایل در هر نوبت مجاز است؛ فایل جدید جایگزین فایل قبلی می‌شود.',
            'files.*.required' => 'انتخاب فایل الزامی است.',
            'files.*.file' => 'فایل ارسالی معتبر نیست.',
            'files.*.max' => 'حجم فایل نباید بیشتر از ۲۰ مگابایت باشد.',
            'files.*.extensions' => 'فرمت فایل باید XLSX یا CSV باشد. فایل نمونه تولیدشده توسط سامانه را بدون تغییر ساختار بارگذاری کنید.',
        ]);

        $importedCount = 0;
        $batchErrors = [];

        foreach ($request->file('files', []) as $index => $file) {
            $filename = $file->getClientOriginalName();
            try {
                $extension = strtolower($file->getClientOriginalExtension());
                if (! in_array($extension, ['xlsx', 'csv'], true)) {
                    throw ValidationException::withMessages([
                        'file' => 'فقط فایل XLSX یا CSV مجاز است.',
                    ]);
                }

                $rows = $parser->parse(
                    $file->getRealPath(),
                    $extension
                );

                $importer->append(
                    $target,
                    auth()->user(),
                    $filename,
                    hash_file('sha256', $file->getRealPath()),
                    $rows
                );

                $importedCount++;
            } catch (ValidationException $exception) {
                foreach ($exception->errors() as $messages) {
                    foreach ($messages as $message) {
                        $batchErrors["files.{$index}"][] = "{$filename}: {$message}";
                    }
                }
            }
        }

        $response = back();
        if ($importedCount > 0) {
            $response = $response->with(
                'success',
                "{$importedCount} فایل با موفقیت ثبت شد و فروش آن‌ها به مجموع قبلی اضافه شد."
            );
        }

        if ($batchErrors !== []) {
            $response = $response->withErrors($batchErrors);
        }

        return $response;
    }

    public function toggleStatus(ProductTarget $target)
    {
        abort_unless($this->companies()->whereKey($target->distribution_company_id)->exists(), 403);

        DB::transaction(function () use ($target) {
            $locked = ProductTarget::query()->lockForUpdate()->findOrFail($target->id);
            abort_unless($locked->allocations()->exists(), 409, 'ابتدا باید فایل تخصیص ویزیتورها ثبت شود.');
            $locked->update(['is_active' => ! $locked->is_active]);
        }, 3);

        return back()->with('success', 'وضعیت تارگت تک‌محصولی با موفقیت تغییر کرد.');
    }

    public function destroy(ProductTarget $target)
    {
        abort_unless($this->companies()->whereKey($target->distribution_company_id)->exists(), 403);

        DB::transaction(function () use ($target) {
            $locked = ProductTarget::query()->withTrashed()->lockForUpdate()->findOrFail($target->id);
            $importIds = $locked->imports()->pluck('id');

            if ($importIds->isNotEmpty()) {
                ProductTargetSale::query()->whereIn('product_target_import_id', $importIds)->delete();
                $locked->imports()->delete();
            }

            $locked->allocations()->delete();
            $locked->forceDelete();
        }, 3);

        return redirect()->route('general-targets.index')
            ->with('success', 'تارگت تک‌محصولی به‌همراه تمام تخصیص‌ها، فایل‌ها و سوابق فروش برای همیشه حذف شد.');
    }

    public function voidImport(Request $request, ProductTargetImport $import)
    {
        abort_unless($this->companies()->whereKey($import->target->distribution_company_id)->exists(), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        DB::transaction(function () use ($import, $data) {
            $locked = ProductTargetImport::query()->lockForUpdate()->findOrFail($import->id);
            if ($locked->status !== 'completed') {
                throw ValidationException::withMessages(['import' => 'این بارگذاری قبلاً باطل شده یا فعال نیست.']);
            }
            $locked->update([
                'status' => 'voided',
                'voided_at' => now(),
                'voided_by' => auth()->id(),
                'void_reason' => $data['reason'],
            ]);
        });

        return back()->with('success', 'بارگذاری باطل شد؛ فروش آن دیگر در مجموع محاسبه نمی‌شود.');
    }
}
