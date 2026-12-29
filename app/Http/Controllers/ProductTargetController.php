<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\DistributionCompany;
use App\Models\Product;
use App\Models\ProductTarget;
use App\Models\ProductTargetImport;
use App\Services\ProductTargetSalesImporter;
use App\Services\ProductTargetSpreadsheetParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductTargetController extends Controller
{
    private function companies()
    {
        $user = auth()->user();
        if ($user->isSystemAdmin()) {
            return DistributionCompany::query()->where('is_active', true);
        }
        if ($user->isCompanyAdmin()) {
            return $user->distributionCompanies()->where('distribution_companies.is_active', true);
        }
        abort(403, 'دسترسی به مدیریت تارگت محصول مجاز نیست.');
    }

    private function allowedCompanyIds(): array
    {
        return $this->companies()->pluck('distribution_companies.id')->all();
    }

    public function index()
    {
        $companyIds = $this->allowedCompanyIds();
        $companies = DistributionCompany::query()->whereIn('id', $companyIds)->orderBy('name')->get();
        $brands = Brand::query()->where('is_active', true)->orderBy('name')->get();
        $products = Product::query()->with('brand')->where('is_active', true)->orderBy('name')->get();
        $targets = ProductTarget::query()
            ->with(['product.brand', 'distributionCompany', 'imports.sales'])
            ->whereIn('distribution_company_id', $companyIds)
            ->latest()
            ->get();

        foreach ($targets as $target) {
            $target->cumulative_sales = $target->imports
                ->where('status', 'completed')
                ->sum(fn ($import) => $import->sales->sum('quantity'));
            $target->import_history = $target->imports->sortByDesc('id');
        }

        return view('product-targets.index', compact('companies', 'brands', 'products', 'targets'));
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

    public function storeProduct(Request $request)
    {
        abort_unless(auth()->user()->isSystemAdmin() || auth()->user()->isCompanyAdmin(), 403);
        $data = $request->validate([
            'brand_id' => ['required', 'exists:brands,id'],
            'code' => ['required', 'string', 'max:80', 'unique:products,code'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        Product::create($data);
        return back()->with('success', 'محصول با موفقیت ثبت شد.');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'distribution_company_id' => ['required', 'integer'],
            'product_id' => ['required', 'exists:products,id'],
            'title' => ['required', 'string', 'max:180'],
            'target_quantity' => ['required', 'numeric', 'gt:0'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);
        abort_unless(in_array((int) $data['distribution_company_id'], $this->allowedCompanyIds(), true), 403);
        $data['created_by'] = auth()->id();
        ProductTarget::create($data);
        return back()->with('success', 'تارگت محصول ثبت شد.');
    }

    public function import(
        Request $request,
        ProductTarget $target,
        ProductTargetSpreadsheetParser $parser,
        ProductTargetSalesImporter $importer
    ) {
        abort_unless(in_array($target->distribution_company_id, $this->allowedCompanyIds(), true), 403);
        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:5'],
            // Validate the uploaded filename extension here instead of Laravel's MIME-based
            // mimes rule. Excel-generated CSV files are commonly reported as text/plain or
            // application/octet-stream by browsers/hosting environments.
            'files.*' => ['required', 'file', 'max:20480', 'extensions:xlsx,csv'],
        ], [
            'files.required' => 'حداقل یک فایل برای بارگذاری انتخاب کنید.',
            'files.array' => 'ساختار فایل‌های ارسالی معتبر نیست.',
            'files.min' => 'حداقل یک فایل برای بارگذاری انتخاب کنید.',
            'files.max' => 'در هر نوبت حداکثر ۵ فایل قابل بارگذاری است.',
            'files.*.required' => 'انتخاب فایل الزامی است.',
            'files.*.file' => 'فایل ارسالی معتبر نیست.',
            'files.*.max' => 'حجم هر فایل نباید بیشتر از ۲۰ مگابایت باشد.',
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

    public function voidImport(Request $request, ProductTargetImport $import)
    {
        abort_unless(auth()->user()->isSystemAdmin() || auth()->user()->isCompanyAdmin(), 403);
        abort_unless(in_array($import->target->distribution_company_id, $this->allowedCompanyIds(), true), 403);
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
