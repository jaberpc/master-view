<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductTarget;
use App\Models\DistributionCompany;
use App\Models\GeneralTarget;
use App\Models\GeneralTargetImport;
use App\Models\GeneralTargetVisitor;
use App\Models\Visitor;
use App\Services\ProductTargetSpreadsheetParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class GeneralTargetController extends Controller
{
    private function companies()
    {
        $user = auth()->user();
        abort_unless($user->isSystemAdmin() || $user->isCompanyAdmin(), 403);
        return DistributionCompany::query()->where('is_active', true)->when(
            $user->isCompanyAdmin(),
            fn ($q) => $q->whereIn('id', $user->distributionCompanies()->select('distribution_companies.id'))
        );
    }

    private function companyIds(): array
    {
        return $this->companies()->pluck('distribution_companies.id')->map(fn ($id) => (int) $id)->all();
    }

    public function index(Request $request)
    {
        $companies = $this->companies()->orderBy('name')->get();
        $brands = Brand::query()->where('is_active', true)->orderBy('name')->get();
        $products = Product::query()->with('brand')->where('is_active', true)
            ->whereIn('distribution_company_id', $this->companyIds())->orderBy('name')->get();
        $query = GeneralTarget::query()->with(['distributionCompany', 'brand', 'allocations.visitor', 'imports'])
            ->whereIn('distribution_company_id', $this->companyIds());
        if ($request->boolean('trash')) {
            abort_unless(auth()->user()->isSystemAdmin(), 403);
            $query->onlyTrashed();
        }
        if ($request->filled('q')) {
            $term = trim($request->string('q')->toString());
            $query->where(fn ($q) => $q->where('title', 'like', "%{$term}%")
                ->orWhereHas('distributionCompany', fn ($c) => $c->where('name', 'like', "%{$term}%")));
        }
        if ($request->filled('status')) $query->where('status', $request->input('status'));
        if ($request->filled('distribution_company_id')) {
            abort_unless(in_array((int) $request->input('distribution_company_id'), $this->companyIds(), true), 403);
            $query->where('distribution_company_id', (int) $request->input('distribution_company_id'));
        }
        $targets = $query->latest()->paginate(20)->withQueryString();
        $productTargets = ProductTarget::query()->with(['product.brand', 'distributionCompany', 'allocations', 'imports.sales'])
            ->whereIn('distribution_company_id', $this->companyIds())
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim($request->string('q')->toString());
                $q->where(fn ($x) => $x->where('title', 'like', "%{$term}%")
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('distributionCompany', fn ($d) => $d->where('name', 'like', "%{$term}%")));
            })->latest()->get();

        foreach ($productTargets as $productTarget) {
            $productTarget->target_quantity = $productTarget->allocations->sum('target_quantity');
            $productTarget->cumulative_sales = $productTarget->imports
                ->where('status', 'completed')
                ->sum(fn ($import) => $import->sales->sum('quantity'));
            $productTarget->import_history = $productTarget->imports->sortByDesc('id');
        }
        return view('general-targets.index', compact('companies', 'brands', 'products', 'targets', 'productTargets'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'distribution_company_id' => ['required', 'integer', Rule::in($this->companyIds())],
            'brand_id' => ['required', 'nullable', 'integer', Rule::exists('brands', 'id')->where(fn ($q) => $q->where('is_active', true))],
            'target_type' => ['required', Rule::in(['carton', 'coverage'])],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reward_amount' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
        ]);
        
        $data['status'] = 'awaiting_file';
        $data['created_by'] = auth()->id();
        $target = GeneralTarget::create($data);
        return redirect()->route('general-targets.index')->with('success', 'تارگت ایجاد شد؛ اکنون فایل کاربران فعال شرکت را دریافت کنید.')->with('download_target_id', $target->id);
    }

    public function downloadTemplate(GeneralTarget $target)
    {
        $this->authorizeTarget($target);
        abort_unless($target->status === 'awaiting_file', 409, 'این تارگت در انتظار فایل اکسل نیست.');
        if (! class_exists(ZipArchive::class)) abort(503, 'افزونه ZIP روی سرور فعال نیست.');
        $visitors = Visitor::query()->where('distribution_company_id', $target->distribution_company_id)
            ->where('is_active', true)->whereNull('deleted_at')
            ->whereHas('user', fn ($q) => $q->where('is_active', true)->where('role', 'visitor'))
            ->with('province:id,name')
            ->orderBy('visitor_code')->get(['id', 'province_id', 'visitor_code', 'report_visitor_code', 'first_name', 'last_name']);

        $path = tempnam(sys_get_temp_dir(), 'general-target-');
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) abort(500, 'ساخت فایل Excel ناموفق بود.');
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="تارگت کاربران" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $headers = ['شناسه ویزیتور', 'کد ویزیتور سامانه', 'کد ویزیتور گزارش', 'نام و نام خانوادگی', 'استان', $target->target_type === 'coverage' ? 'تعداد پوشش مشتری' : 'تعداد کارتن'];
        $rows = [$headers];
        foreach ($visitors as $visitor) $rows[] = [(string)$visitor->id, (string)$visitor->visitor_code, (string)$visitor->report_visitor_code, trim($visitor->first_name.' '.$visitor->last_name), (string)($visitor->province?->name ?? ''), ''];
        $xmlRows = '';
        foreach ($rows as $ri => $row) {
            $cells = '';
            foreach ($row as $ci => $value) {
                $n = $ci + 1; $col = '';
                while ($n > 0) { $rem = ($n - 1) % 26; $col = chr(65 + $rem).$col; $n = intdiv($n - 1, 26); }
                $ref = $col.($ri + 1);
                $v = htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $cells .= '<c r="'.$ref.'" t="inlineStr"><is><t>'.$v.'</t></is></c>';
            }
            $xmlRows .= '<row r="'.($ri + 1).'">'.$cells.'</row>';
        }
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><sheetData>'.$xmlRows.'</sheetData></worksheet>');
        $zip->close();
        return response()->download($path, 'general-target-'.$target->id.'-visitors.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function uploadFinalFile(Request $request, GeneralTarget $target, ProductTargetSpreadsheetParser $parser)
    {
        $this->authorizeTarget($target);
        abort_unless($target->status === 'awaiting_file', 409, 'وضعیت این تارگت اجازه بارگذاری فایل نهایی را نمی‌دهد.');
        $request->validate(['file' => ['required', 'file', 'max:10240', 'mimes:xlsx,csv']]);
        $file = $request->file('file');
        $matrixRows = $parser->parse($file->getRealPath(), strtolower($file->getClientOriginalExtension()), $target->target_type);
        $errors = [];
        $seen = [];
        $validated = [];
        foreach ($matrixRows as $i => $row) {
            $line = $i + 2;
            $code = trim((string)($row['visitor_code'] ?? ''));
            $qty = $row['quantity'] ?? null;
            if ($code === '' || !is_numeric($qty) || !is_finite((float)$qty) || (float)$qty <= 0) {
                $errors[] = "ردیف {$line}: شناسه/کد ویزیتور یا تعداد هدف خالی و نامعتبر است.";
                continue;
            }
            if (isset($seen[$code])) { $errors[] = "ردیف {$line}: ویزیتور تکراری است."; continue; }
            $seen[$code] = true;
            $validated[$code] = (float)$qty;
        }
        if ($errors) throw ValidationException::withMessages(['file' => $errors]);
        if (!$validated) throw ValidationException::withMessages(['file' => 'فایل هیچ تخصیص معتبری ندارد.']);

        $visitors = Visitor::query()->where('distribution_company_id', $target->distribution_company_id)
            ->where('is_active', true)->whereNull('deleted_at')
            ->whereHas('user', fn ($q) => $q->where('is_active', true)->where('role', 'visitor'))
            ->whereIn('id', array_keys($validated))->get()->keyBy('id');
        $unknown = array_diff(array_keys($validated), $visitors->keys()->all());
        if ($unknown) throw ValidationException::withMessages(['file' => 'شناسه ویزیتور نامعتبر، غیرفعال یا متعلق به شرکت دیگری است: '.implode('، ', $unknown)]);

        DB::transaction(function () use ($target, $validated, $file) {
            $locked = GeneralTarget::query()->lockForUpdate()->findOrFail($target->id);
            abort_unless($locked->status === 'awaiting_file', 409);
            $hash = hash_file('sha256', $file->getRealPath());
            if ($locked->imports()->where('file_sha256', $hash)->exists()) {
                throw ValidationException::withMessages(['file' => 'این فایل قبلاً برای همین تارگت بارگذاری شده است.']);
            }
            $import = GeneralTargetImport::create([
                'general_target_id' => $locked->id,
                'uploaded_by' => auth()->id(),
                'original_filename' => Str::limit($file->getClientOriginalName(), 255, ''),
                'file_sha256' => $hash,
                'row_count' => count($validated),
                'status' => 'completed',
                'imported_at' => now(),
            ]);
            foreach ($validated as $visitorId => $quantity) {
                GeneralTargetVisitor::create([
                    'general_target_id' => $locked->id,
                    'visitor_id' => $visitorId,
                    'target_cartons' => $quantity,
                    'is_active' => true,
                ]);
            }
            $locked->update(['status' => 'active', 'finalized_by' => auth()->id(), 'finalized_at' => now()]);
        }, 3);
        return back()->with('success', 'فایل نهایی تأیید شد و تارگت برای ویزیتورهای درج‌شده فعال شد.');
    }

    public function destroy(GeneralTarget $target)
    {
        $this->authorizeTarget($target);
        abort_unless(in_array($target->status, ['draft', 'awaiting_file', 'active', 'inactive'], true), 409);
        // Soft deletion preserves the target, allocations and uploaded-file audit trail.
        $target->delete();
        return back()->with('success', 'تارگت به زباله‌دان منتقل شد؛ اطلاعات و سوابق آن حفظ شده‌اند.');
    }

    public function forceDestroy(int $target)
    {
        abort_unless(auth()->user()->isSystemAdmin(), 403);
        $record = GeneralTarget::withTrashed()->findOrFail($target);
        $this->authorizeTarget($record);
        abort_unless($record->trashed(), 409, 'برای حذف دائمی، ابتدا تارگت باید در زباله‌دان باشد.');
        // Child allocation/import rows are removed by their database cascade constraints.
        $record->forceDelete();
        return redirect()->route('general-targets.index', ['trash' => 1])
            ->with('success', 'تارگت و تمام تخصیص‌ها و سوابق واردسازی آن به‌صورت دائمی حذف شدند.');
    }

    public function restore(int $target)
    {
        abort_unless(auth()->user()->isSystemAdmin(), 403);
        $record = GeneralTarget::withTrashed()->findOrFail($target);
        $this->authorizeTarget($record);
        $record->restore();
        return back()->with('success', 'تارگت بازیابی شد.');
    }

    public function toggleStatus(GeneralTarget $target)
    {
        $this->authorizeTarget($target);
        abort_unless(in_array($target->status, ['active', 'inactive'], true), 409, 'فقط تارگت نهایی‌شده قابل فعال یا غیرفعال‌سازی است.');
        $target->update(['status' => $target->status === 'active' ? 'inactive' : 'active']);
        return back()->with('success', $target->status === 'active' ? 'تارگت فعال شد.' : 'تارگت غیرفعال شد؛ سوابق حفظ شدند.');
    }

    private function authorizeTarget(GeneralTarget $target): void
    {
        abort_unless(in_array((int)$target->distribution_company_id, $this->companyIds(), true), 403);
    }
}