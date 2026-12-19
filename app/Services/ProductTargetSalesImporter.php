<?php

namespace App\\Services;

use App\\Models\\ProductTarget;
use App\\Models\\ProductTargetImport;
use App\\Models\\User;
use App\\Models\\Visitor;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Carbon;
use Illuminate\\Validation\\ValidationException;

class ProductTargetSalesImporter
{
    /**
     * Replace the active sales snapshot for one product target.
     *
     * Rows must already be parsed from the uploaded spreadsheet and contain:
     * product_code, visitor_code and quantity.
     */
    public function replace(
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
                ->with('product')
                ->lockForUpdate()
                ->findOrFail($target->getKey());

            if (! $target->product || ! $target->product->is_active) {
                throw ValidationException::withMessages([
                    'product' => 'محصول تارگت معتبر یا فعال نیست.',
                ]);
            }

            if (count($rows) === 0) {
                throw ValidationException::withMessages([
                    'file' => 'فایل هیچ ردیف فروش معتبری ندارد.',
                ]);
            }

            $visitorCodes = [];
            $normalizedRows = [];
            $errors = [];

            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $productCode = trim((string) ($row['product_code'] ?? ''));
                $visitorCode = trim((string) ($row['visitor_code'] ?? ''));
                $quantity = $row['quantity'] ?? null;

                if ($productCode === '' || $productCode !== (string) $target->product->code) {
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

            $visitors = Visitor::query()
                ->where('distribution_company_id', $target->distribution_company_id)
                ->whereIn('visitor_code', array_keys($visitorCodes))
                ->get()
                ->keyBy('visitor_code');

            $unknownCodes = array_diff(array_keys($visitorCodes), $visitors->keys()->all());

            if ($unknownCodes !== []) {
                throw ValidationException::withMessages([
                    'visitors' => 'کد ویزیتور در شرکت پخش انتخاب‌شده یافت نشد: '.implode('، ', $unknownCodes),
                ]);
            }

            $previousImports = ProductTargetImport::query()
                ->where('product_target_id', $target->id)
                ->where('status', 'completed')
                ->lockForUpdate()
                ->get();

            $import = ProductTargetImport::create([
                'product_target_id' => $target->id,
                'uploaded_by' => $uploader?->id,
                'original_filename' => mb_substr($originalFilename, 0, 255),
                'file_sha256' => strtolower($fileSha256),
                'status' => 'completed',
                'row_count' => count($normalizedRows),
                'imported_at' => Carbon::now(),
            ]);

            foreach ($normalizedRows as $row) {
                $import->sales()->create([
                    'visitor_id' => $visitors[$row['visitor_code']]->id,
                    'quantity' => $row['quantity'],
                ]);
            }

            foreach ($previousImports as $previousImport) {
                $previousImport->sales()->delete();
                $previousImport->update([
                    'status' => 'replaced',
                    'replaced_at' => Carbon::now(),
                ]);
            }

            return $import->load('sales');
        }, 3);
    }
}
