<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\DistributionCompany;
use App\Models\Product;
use App\Models\ProductTarget;
use App\Models\ProductTargetImport;
use App\Models\GeneralTarget;
use App\Services\ProductTargetSalesImporter;
use App\Services\ProductTargetSpreadsheetParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        if ($user->isCompanyAdmin()) {
            return $user->distributionCompanies()->where('distribution_companies.is_active', true);
        }
        abort(403, 'دسترسی به مدیریت تارگت محصول مجاز نیست.');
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
            'target_quantity' => ['required', 'numeric', 'gt:0'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);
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
            'files.*' => ['required', 'file', 'max:20480', 'mimes:xlsx,csv,txt'],
        ]);

        $importedCount = 0;
        $batchErrors = [];

        foreach ($request->file('files', []) as $index => $file) {
            $filename = $file->getClientOriginalName();
            try {
                $extension = strtolower($file->getClientOriginalExtension());
                if (! in_array($extension, ['xlsx', 'csv', 'txt'], true)) {
                    throw ValidationException::withMessages([
                        'file' => 'فقط فایل XLSX یا CSV مجاز است.',
                    ]);
                }

                $rows = $parser->parse(
                    $file->getRealPath(),
                    $extension === 'txt' ? 'csv' : $extension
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
