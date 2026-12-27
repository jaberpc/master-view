<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class ProductTargetSpreadsheetParser
{
    public function parse(string $path, string $extension, string $targetType = 'carton'): array
    {
        $matrix = strtolower($extension) === 'csv'
            ? $this->readCsv($path)
            : $this->readXlsx($path);

        if (count($matrix) < 2) {
            throw ValidationException::withMessages(['file' => 'فایل باید شامل سطر عنوان و حداقل یک ردیف فروش باشد.']);
        }

        $headers = array_map(fn ($value) => $this->normalize((string) $value), $matrix[0]);
        $visitorIndex = $this->findHeader($headers, ['شناسه ویزیتور', 'کد ویزیتور', 'کدویزیتور', 'visitor code', 'visitor_code']);
        $visitorNameIndex = $this->findHeader($headers, ['ویزیتور', 'نام ویزیتور', 'نامویزیتور', 'visitor']);
        $quantityAliases = $targetType === 'coverage'
            ? ['تعداد پوشش مشتری', 'پوشش مشتری', 'تعداد پوشش', 'coverage', 'customer coverage']
            : ['تعداد کارتن', 'کارتن خالص (کارتن)', 'کارتن خالص', 'تعداد فروش', 'مقدار فروش', 'quantity', 'sales'];
        $quantityIndex = $this->findHeader($headers, $quantityAliases);
        $productIndex = $this->findHeader($headers, ['کد کالا', 'کد محصول', 'product code', 'product_code']);

        if ($visitorIndex === null && $visitorNameIndex === null) {
            throw ValidationException::withMessages(['file' => 'ستون کد ویزیتور یا ستون ویزیتور در فایل پیدا نشد.']);
        }
        if ($quantityIndex === null) {
            $message = $targetType === 'coverage'
                ? 'ستون تعداد پوشش مشتری در فایل پیدا نشد.'
                : 'ستون مقدار فروش یا کارتن خالص در فایل پیدا نشد.';
            throw ValidationException::withMessages(['file' => $message]);
        }

        $rows = [];
        foreach (array_slice($matrix, 1) as $line => $values) {
            $visitorCode = $visitorIndex !== null ? $this->normalizeCode((string) ($values[$visitorIndex] ?? '')) : '';
            $visitorName = $visitorNameIndex !== null ? trim((string) ($values[$visitorNameIndex] ?? '')) : '';
            if ($visitorName !== '' && preg_match('/^\s*(\d+)\s*[-–]/u', $visitorName, $visitorMatch)) {
                $visitorCode = $this->normalizeCode($visitorMatch[1]);
            }

            $quantity = $this->number($values[$quantityIndex] ?? null);
            $productCode = $productIndex !== null ? trim((string) ($values[$productIndex] ?? '')) : '';

            if ($visitorCode === '' && ($quantity === null || $quantity === 0.0)) {
                continue;
            }

            $rows[] = [
                'visitor_code' => $visitorCode,
                'quantity' => $quantity,
                'product_code' => $productCode,
            ];
        }

        return $rows;
    }

    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if (! $handle) {
            throw ValidationException::withMessages(['file' => 'خواندن فایل ممکن نیست.']);
        }
        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            if (isset($row[0])) {
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0]);
            }
            $rows[] = $row;
        }
        fclose($handle);
        return $rows;
    }

    private function readXlsx(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw ValidationException::withMessages(['file' => 'افزونه PHP zip روی سرور فعال نیست.']);
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages(['file' => 'فایل Excel معتبر نیست یا قابل بازشدن نیست.']);
        }

        $shared = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $xml = simplexml_load_string($sharedXml, 'SimpleXMLElement', LIBXML_NONET);
            if ($xml !== false) {
                foreach ($xml->xpath('//*[local-name()="si"]') ?: [] as $item) {
                    $text = '';
                    foreach ($item->xpath('.//*[local-name()="t"]') ?: [] as $node) {
                        $text .= (string) $node;
                    }
                    $shared[] = $text;
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheetXml === false) {
            throw ValidationException::withMessages(['file' => 'برگه اول فایل Excel پیدا نشد.']);
        }

        $xml = simplexml_load_string($sheetXml, 'SimpleXMLElement', LIBXML_NONET);
        if ($xml === false) {
            throw ValidationException::withMessages(['file' => 'ساختار فایل Excel قابل خواندن نیست.']);
        }

        $matrix = [];
        foreach ($xml->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') ?: [] as $row) {
            $values = [];
            foreach ($row->xpath('./*[local-name()="c"]') ?: [] as $cell) {
                preg_match('/^[A-Z]+/', (string) $cell['r'], $match);
                $column = $this->columnIndex($match[0] ?? 'A');
                $type = (string) $cell['t'];
                $valueNodes = $cell->xpath('./*[local-name()="v"]') ?: [];
                $value = isset($valueNodes[0]) ? (string) $valueNodes[0] : '';

                if ($type === 's') {
                    $value = $shared[(int) $value] ?? '';
                } elseif ($type === 'inlineStr') {
                    $textNodes = $cell->xpath('.//*[local-name()="is"]//*[local-name()="t"]') ?: [];
                    $value = implode('', array_map(static fn ($node) => (string) $node, $textNodes));
                }

                while (count($values) <= $column) {
                    $values[] = null;
                }
                $values[$column] = $value;
            }

            if ($values !== []) {
                $matrix[] = $values;
            }
        }

        return $matrix;
    }

    private function columnIndex(string $letters): int
    {
        $number = 0;
        foreach (str_split($letters) as $letter) {
            $number = $number * 26 + ord($letter) - 64;
        }
        return $number - 1;
    }

    private function normalize(string $value): string
    {
        $value = str_replace(['ي', 'ك', '‌', 'ـ'], ['ی', 'ک', '', ''], trim(mb_strtolower($value)));
        return preg_replace('/\s+/u', ' ', $value);
    }

    private function normalizeCode(string $value): string
    {
        $value = str_replace(['ي', 'ك', '‌', 'ـ'], ['ی', 'ک', '', ''], mb_strtolower(trim($value)));
        return preg_replace('/\\s+/u', ' ', $value) ?? $value;
    }

    private function findHeader(array $headers, array $aliases): ?int
    {
        foreach ($headers as $index => $header) {
            foreach ($aliases as $alias) {
                if ($header === $this->normalize($alias)) {
                    return $index;
                }
            }
        }
        return null;
    }

    private function number(mixed $value): ?float
    {
        $value = strtr(trim((string) $value), ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','٬'=>'','،'=>'','٫'=>'.',','=>'']);
        return is_numeric($value) ? (float) $value : null;
    }
}
