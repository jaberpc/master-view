<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\GeneralTarget;
use App\Models\GeneralTargetImport;
use App\Models\GeneralTargetSale;
use App\Models\Visitor;
use App\Services\GeneralTargetSalesSpreadsheetParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GeneralTargetSalesImportController extends Controller
{
    private function companyIds(): array
    {
        $user = auth()->user();
        abort_unless($user->isSystemAdmin() || $user->isCompanyAdmin(), 403);
        return $user->isSystemAdmin()
            ? \App\Models\DistributionCompany::where('is_active', true)->pluck('id')->all()
            : $user->distributionCompanies()->where('distribution_companies.is_active', true)->pluck('distribution_companies.id')->all();
    }

    public function store(Request $request, GeneralTargetSalesSpreadsheetParser $parser)
    {
        abort_unless(auth()->user()->isSystemAdmin(), 403, 'فقط مدیر سیستم مجاز به بارگذاری فروش است.');
        $request->validate([
            'file' => ['required', 'file', 'max:20480', 'mimes:xlsx,csv'],
            'target_ids' => ['required', 'array', 'min:1'],
            'target_ids.*' => ['required', 'integer', 'distinct'],
        ]);
        $file = $request->file('file');
        $hash = hash_file('sha256', $file->getRealPath());
        $rows = $parser->parse($file->getRealPath(), strtolower($file->getClientOriginalExtension()));
        $ids = array_map('intval', $request->input('target_ids'));
        $targets = GeneralTarget::query()->with('allocations')->whereIn('id', $ids)
            ->whereIn('distribution_company_id', $this->companyIds())->where('status', 'active')->get()->keyBy('id');
        $errors = [];
        if ($targets->count() !== count(array_unique($ids))) $errors[] = 'یکی از تارگت‌های انتخابی وجود ندارد، فعال نیست یا دسترسی به آن ندارید.';

        // Sales snapshots are accepted only while the target's configured period is active.
        $today = now()->toDateString();
        foreach ($targets as $target) {
            if ($target->start_date && $target->start_date->toDateString() > $today) {
                $errors[] = "تارگت «{$target->title}» هنوز شروع نشده است؛ بارگذاری فروش از تاریخ شروع امکان‌پذیر است.";
            } elseif ($target->end_date && $target->end_date->toDateString() < $today) {
                $errors[] = "مهلت تارگت «{$target->title}» به پایان رسیده است؛ امکان ثبت گزارش فروش جدید وجود ندارد.";
            }
        }

        $brands = Brand::query()->where('is_active', true)->get();
        $brandMap = [];
        foreach ($brands as $b) foreach ([$b->name, $b->persian_name, $b->english_name, $b->code] as $n) {
            if (trim((string) $n) !== '') $brandMap[$this->key($n)] = $b;
        }

        $visitorCodes = collect($rows)->pluck('visitor_code')->filter()->unique();
        $visitors = Visitor::query()->whereIn('distribution_company_id', $targets->pluck('distribution_company_id')->unique())
            ->where('is_active', true)->whereNull('deleted_at')
            ->where(function ($q) use ($visitorCodes) {
                $q->whereIn('report_visitor_code', $visitorCodes)->orWhereIn('visitor_code', $visitorCodes);
            })->get();
        $visitorMap = [];
        foreach ($visitors as $v) {
            foreach ([$v->report_visitor_code, $v->visitor_code] as $code) {
                if ($code !== null && $code !== '') $visitorMap[$v->distribution_company_id.':'.$this->digits((string) $code)] = $v;
            }
        }

        $seen = [];
        $prepared = [];
        foreach ($rows as $row) {
            $line = $row['line'];
            if ($row['visitor_code'] === '' || $row['brand'] === '') {
                $errors[] = "ردیف {$line}: کد ویزیتور یا برند خالی است.";
                continue;
            }
            $duplicateKey = $row['visitor_code'].'|'.$row['brand_key'];
            if (isset($seen[$duplicateKey])) {
                $errors[] = "ردیف {$line}: ترکیب کد ویزیتور و برند تکراری است.";
                continue;
            }
            $seen[$duplicateKey] = true;
            $brand = $brandMap[$row['brand_key']] ?? null;
            if (!$brand) { $errors[] = "ردیف {$line}: برند «{$row['brand']}» در سامانه پیدا نشد یا فعال نیست."; continue; }

            $brandTargets = $targets->filter(fn ($t) => (int) $t->brand_id === (int) $brand->id);
            if ($brandTargets->isEmpty()) {
                $errors[] = "ردیف {$line}: برای برند «{$row['brand']}» تارگت انتخاب‌شده‌ای وجود ندارد.";
                continue;
            }

            $matchingCompanies = $brandTargets->filter(
                fn ($target) => isset($visitorMap[$target->distribution_company_id.':'.$row['visitor_code']])
            )->pluck('distribution_company_id')->unique()->values();
            if ($matchingCompanies->isEmpty()) {
                $errors[] = "ردیف {$line}: کد ویزیتور در شرکت‌های پخش تارگت‌های انتخاب‌شده پیدا نشد یا ویزیتور غیرفعال است.";
                continue;
            }
            if ($matchingCompanies->count() > 1) {
                $errors[] = "ردیف {$line}: کد ویزیتور در بیش از یک شرکت پخش پیدا شد؛ انتخاب تارگت‌ها مبهم است.";
                continue;
            }

            $companyTargets = $brandTargets->where('distribution_company_id', $matchingCompanies->first());
            foreach ($companyTargets->groupBy('target_type') as $type => $typedTargets) {
                if ($typedTargets->count() > 1) {
                    $errors[] = "ردیف {$line}: برای برند «{$row['brand']}» در شرکت پخش، بیش از یک تارگت از نوع «{$type}» انتخاب شده است.";
                    continue;
                }
                $target = $typedTargets->first();
                $visitor = $visitorMap[$target->distribution_company_id.':'.$row['visitor_code']];
                $quantity = $target->target_type === 'coverage'
                    ? $row['coverage_quantity']
                    : ($target->target_type === 'carton' ? $row['carton_quantity'] : null);
                if ($quantity === null || !is_finite((float) $quantity) || $quantity < 0) {
                    $metric = $target->target_type === 'coverage' ? 'پوشش مشتری' : 'فروش کارتن خالص';
                    $errors[] = "ردیف {$line}: مقدار ستون «{$metric}» خالی یا نامعتبر است.";
                    continue;
                }
                $allocation = $target->allocations->firstWhere('visitor_id', $visitor->id);
                if (!$allocation || !$allocation->is_active) {
                    $errors[] = "ردیف {$line}: این ویزیتور در تارگت «{$target->title}» تخصیص فعال ندارد.";
                    continue;
                }
                $prepared[] = ['target' => $target, 'visitor' => $visitor, 'quantity' => $quantity, 'line' => $line];
            }
        }
        foreach ($targets as $target) {
            if ($target->imports()->where('file_sha256', $hash)->exists()) $errors[] = "فایل قبلاً برای تارگت «{$target->title}» ثبت شده است.";
        }
        if (!$rows) $errors[] = 'فایل هیچ ردیف فروشی ندارد.';
        if ($errors) throw ValidationException::withMessages(['file' => $errors]);

        DB::transaction(function () use ($prepared, $targets, $hash, $file) {
            foreach ($targets as $target) {
                $items = array_values(array_filter($prepared, fn ($p) => $p['target']->id === $target->id));
                if (!$items) continue;

                // Each uploaded file is a new snapshot for this target, not an increment.
                // Keep prior imports for audit, but exclude them from visitor progress.
                $target->imports()->where('status', 'completed')->update(['status' => 'superseded']);

                $import = GeneralTargetImport::create([
                    'general_target_id' => $target->id, 'uploaded_by' => auth()->id(),
                    'original_filename' => Str::limit($file->getClientOriginalName(), 255, ''),
                    'file_sha256' => $hash, 'row_count' => count($items),
                    'status' => 'completed', 'imported_at' => now(),
                ]);
                foreach ($items as $item) GeneralTargetSale::create([
                    'general_target_import_id' => $import->id,
                    'visitor_id' => $item['visitor']->id,
                    'quantity' => $item['quantity'],
                ]);
            }
        }, 3);
        return back()->with('success', 'فروش فایل با موفقیت ثبت شد؛ تمام ردیف‌ها اعتبارسنجی شدند.');
    }

    public function void(Request $request, GeneralTargetImport $import)
    {
        abort_unless(auth()->user()->isSystemAdmin(), 403, 'فقط مدیر سیستم مجاز به اصلاح سوابق فروش است.');
        abort_unless(in_array($import->target->distribution_company_id, $this->companyIds(), true), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        DB::transaction(function () use ($import, $data) {
            $locked = GeneralTargetImport::query()->lockForUpdate()->findOrFail($import->id);
            if ($locked->status !== 'completed') throw ValidationException::withMessages(['import' => 'این بارگذاری قبلاً باطل شده است.']);
            $targetId = $locked->general_target_id;
            $locked->update(['status' => 'voided', 'voided_at' => now(), 'voided_by' => auth()->id(), 'void_reason' => $data['reason']]);

            // If the active snapshot is voided, restore the latest previously superseded snapshot.
            $hasActiveSnapshot = GeneralTargetImport::query()
                ->where('general_target_id', $targetId)->where('status', 'completed')->exists();
            if (!$hasActiveSnapshot) {
                $previous = GeneralTargetImport::query()
                    ->where('general_target_id', $targetId)->where('status', 'superseded')
                    ->orderByDesc('imported_at')->orderByDesc('id')->lockForUpdate()->first();
                if ($previous) $previous->update(['status' => 'completed']);
            }
        }, 3);
        return back()->with('success', 'بارگذاری باطل شد و از محاسبه فروش خارج شد.');
    }

    private function key(string $v): string
    {
        $v = str_replace(['ي','ك','‌','ـ'], ['ی','ک','',''], mb_strtolower(trim($v)));
        return preg_replace('/\s+/u', ' ', $v) ?? $v;
    }

    private function digits(string $v): string
    {
        return strtr(trim($v), ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
    }
}
