<?php

namespace App\Services;

use App\Models\ProductTarget;
use App\Models\ProductTargetImport;
use App\Models\ProductTargetVisitor;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductTargetSalesImporter
{
    /**
     * Replace the previous sales snapshot with the latest valid upload for this target.
     *
     * Rows must already be parsed from the uploaded spreadsheet and contain:
     * product_code, visitor_code and quantity.
     */
    public function append(
        ProductTarget $target,
        ?User $uploader,
        string $originalFilename,
        string $fileSha256,
        array $rows
    ): ProductTargetImport {
        if (! preg_match('/^[a-f0-9]{64}$/i', $fileSha256)) {
            throw ValidationException::withMessages([
                'file' => 'هش فایل معتبر نیست.',
            ]);
        }

        return DB::transaction(function () use (
            $target,
            $uploader,
            $originalFilename,
            $fileSha256,
            $rows
        ) {
            $target = ProductTarget::query()
                ->with(['product', 'allocations'])
                ->lockForUpdate()
                ->findOrFail($target->getKey());

            $today = now()->toDateString();
            if (! $target->is_active || $today < $target->start_date->toDateString() || $today > $target->end_date->toDateString()) {
                throw ValidationException::withMessages([
                    'target' => 'مهلت این تارگت به پایان رسیده یا هنوز شروع نشده است؛ امکان ثبت فروش وجود ندارد.',
                ]);
            }

            if ($target->allocations->isEmpty() && (float) $target->target_quantity <= 0) {
                throw ValidationException::withMessages([
                    'target' => 'برای این تارگت هنوز فایل تخصیص اهداف ویزیتورها تأیید نشده است.',
                ]);
            }

            if (! $target->product || ! $target->product->is_active) {
                throw ValidationException::withMessages([
                    'product' => 'محصول تارگت معتبر یا فعال نیست.',
                ]);
            }

            if ($target->product->distribution_company_id !== null
                && (int) $target->product->distribution_company_id !== (int) $target->distribution_company_id) {
                throw ValidationException::withMessages([
                    'product' => 'شرکت پخش محصول با شرکت پخش تارگت مطابقت ندارد.',
                ]);
            }

            if (count($rows) === 0) {
                throw ValidationException::withMessages([
                    'file' => 'فایل هیچ ردیف فروش معتبری ندارد.',
                ]);
            }

            $normalizedRows = [];
            $visitorCodes = [];
            $errors = [];

            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $productCode = trim((string) ($row['product_code'] ?? ''));
                $visitorCode = $this->normalizeVisitorCode((string) ($row['visitor_code'] ?? ''));
                $quantity = $row['quantity'] ?? null;

                if ($productCode !== '' && $productCode !== (string) $target->product->code) {
                    $errors["row_{$line}"] = "ردیف {$line}: کد کالا با محصول تارگت مطابقت ندارد.";
                    continue;
                }

                if ($visitorCode === '') {
                    $errors["row_{$line}"] = "ردیف {$line}: کد ویزیتور خالی است.";
                    continue;
                }

                if (! is_numeric($quantity) || ! is_finite((float) $quantity) || (float) $quantity < 0) {
                    $errors["row_{$line}"] = "ردیف {$line}: مقدار فروش نامعتبر است.";
                    continue;
                }

                if (isset($visitorCodes[$visitorCode])) {
                    $errors["row_{$line}"] = "ردیف {$line}: کد ویزیتور تکراری است.";
                    continue;
                }

                $visitorCodes[$visitorCode] = true;
                $normalizedRows[] = [
                    'visitor_code' => $visitorCode,
                    'quantity' => number_format((float) $quantity, 3, '.', ''),
                ];
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $normalizedHash = strtolower($fileSha256);
            $alreadyImported = ProductTargetImport::query()
                ->where('product_target_id', $target->id)
                ->where('file_sha256', $normalizedHash)
                ->exists();

            if ($alreadyImported) {
                throw ValidationException::withMessages([
                    'file' => 'این فایل قبلاً برای همین تارگت بارگذاری شده است؛ برای جلوگیری از دوباره‌شماری، مجدداً ثبت نشد.',
                ]);
            }

            $visitors = Visitor::query()
                ->where('distribution_company_id', $target->distribution_company_id)
                ->where('is_active', true)
                ->whereIn('report_visitor_code', array_keys($visitorCodes))
                ->get()
                ->keyBy('report_visitor_code');

            $unknownCodes = array_diff(array_keys($visitorCodes), $visitors->keys()->all());

            if ($unknownCodes !== []) {
                throw ValidationException::withMessages([
                    'visitors' => 'کد ویزیتورِ گزارش در شرکت پخش انتخاب‌شده یافت نشد: '.implode('، ', $unknownCodes),
                ]);
            }

            $allocatedVisitorIds = $target->allocations->pluck('visitor_id')->map(fn ($id) => (int) $id)->all();
            $unallocatedCodes = $allocatedVisitorIds === [] ? [] : $visitors->filter(fn ($visitor) => ! in_array((int) $visitor->id, $allocatedVisitorIds, true))
                ->keys()->all();
            if ($unallocatedCodes !== []) {
                throw ValidationException::withMessages([
                    'visitors' => 'برای این ویزیتورها در فایل تخصیص هدف تعیین نشده است: '.implode('، ', $unallocatedCodes),
                ]);
            }

            // Keep the previous snapshot intact until the new file has passed every validation.\n            $previousImports = ProductTargetImport::query()\n                ->where('product_target_id', $target->id)\n                ->where('status', 'completed')\n                ->lockForUpdate()\n                ->get();\n\n            $import = ProductTargetImport::create([
                'product_target_id' => $target->id,
                'uploaded_by' => $uploader?->id,
                'original_filename' => mb_substr($originalFilename, 0, 255),
                'file_sha256' => $normalizedHash,
                'status' => 'completed',
                'row_count' => count($normalizedRows),
                'imported_at' => now(),
            ]);

            foreach ($normalizedRows as $row) {
                $import->sales()->create([
                    'visitor_id' => $visitors[$row['visitor_code']]->id,
                    'quantity' => $row['quantity'],
                ]);
            }

            // Only after the new import and all its sales rows are saved, supersede prior active imports.\n            ProductTargetImport::query()\n                ->whereIn('id', $previousImports->pluck('id'))\n                ->update(['status' => 'superseded', 'replaced_at' => now()]);\n\n            return $import->load('sales');
        }, 3);
    }
    private function normalizeVisitorCode(string $value): string
    {
        $value = str_replace(['ي', 'ك', '‌', 'ـ'], ['ی', 'ک', '', ''], mb_strtolower(trim($value)));
        return preg_replace('/\\s+/u', ' ', $value) ?? $value;
    }
}
