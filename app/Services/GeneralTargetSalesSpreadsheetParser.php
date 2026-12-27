<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use ZipArchive;

class GeneralTargetSalesSpreadsheetParser
{
    public function parse(string $path, string $extension): array
    {
        $matrix = strtolower($extension) === 'csv' ? $this->readCsv($path) : $this->readXlsx($path);
        if (!$matrix) throw ValidationException::withMessages(['file' => 'فایل خالی است یا سطر عنوان ندارد.']);

        $headerLine = array_key_first($matrix);
        $headers = array_map(fn ($v) => $this->normalize((string) $v), $matrix[$headerLine]);
        $visitor = $this->header($headers, ['کد ویزیتور', 'کدویزیتور', 'visitor code', 'visitor_code']);
        $brand = $this->header($headers, ['برند', 'نام برند', 'brand']);
        $coverage = $this->header($headers, ['پوشش مشتری', 'تعداد پوشش مشتری', 'پوشش ماه', 'coverage', 'customer coverage']);
        $cartons = $this->header($headers, ['فروش کارتن خالص', 'کارتن خالص', 'کارتن خالص (کارتن)', 'net carton sales', 'quantity']);
        $missing = [];
        if ($visitor === null) $missing[] = 'کد ویزیتور';
        if ($brand === null) $missing[] = 'برند';
        if ($coverage === null && $cartons === null) $missing[] = 'فروش کارتن خالص یا پوشش مشتری';
        if ($missing) throw ValidationException::withMessages(['file' => 'ستون‌های الزامی پیدا نشد: '.implode('، ', $missing)]);

        $rows = [];
        foreach ($matrix as $line => $values) {
            if ($line === $headerLine) continue;
            $code = $this->digits(trim((string) ($values[$visitor] ?? '')));
            $brandName = trim((string) ($values[$brand] ?? ''));
            $rawCartons = $cartons === null ? null : ($values[$cartons] ?? null);
            $rawCoverage = $coverage === null ? null : ($values[$coverage] ?? null);
            if ($code === '' && $brandName === '' && trim((string) $rawCartons) === '' && trim((string) $rawCoverage) === '') continue;
            $rows[] = [
                'line' => $line,
                'visitor_code' => $code,
                'brand' => $brandName,
                'brand_key' => $this->normalize($brandName),
                'carton_quantity' => $this->number($rawCartons),
                'coverage_quantity' => $this->number($rawCoverage),
            ];
        }
        return $rows;
    }

    private function readCsv(string $path): array
    {
        $h = fopen($path, 'rb');
        if (!$h) throw ValidationException::withMessages(['file' => 'خواندن فایل ممکن نیست.']);
        $rows = [];
        $line = 0;
        while (($r = fgetcsv($h)) !== false) {
            $line++;
            if (isset($r[0])) $r[0] = preg_replace('/^\xEF\xBB\xBF/', '', $r[0]);
            $rows[$line] = $r;
        }
        fclose($h);
        return $rows;
    }

    private function readXlsx(string $path): array
    {
        if (!class_exists(ZipArchive::class)) throw ValidationException::withMessages(['file' => 'افزونه PHP zip روی سرور فعال نیست.']);
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw ValidationException::withMessages(['file' => 'فایل Excel معتبر نیست.']);
        $shared = [];
        if (($s = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $x = simplexml_load_string($s, 'SimpleXMLElement', LIBXML_NONET);
            if ($x) foreach ($x->xpath('//*[local-name()="si"]') ?: [] as $item) {
                $v = '';
                foreach ($item->xpath('.//*[local-name()="t"]') ?: [] as $node) $v .= (string) $node;
                $shared[] = $v;
            }
        }
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheet === false) throw ValidationException::withMessages(['file' => 'برگه اول فایل Excel پیدا نشد.']);
        $xml = simplexml_load_string($sheet, 'SimpleXMLElement', LIBXML_NONET);
        if (!$xml) throw ValidationException::withMessages(['file' => 'ساختار فایل Excel قابل خواندن نیست.']);
        $matrix = [];
        foreach ($xml->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') ?: [] as $row) {
            $line = (int) $row['r'];
            $values = [];
            foreach ($row->xpath('./*[local-name()="c"]') ?: [] as $cell) {
                preg_match('/^[A-Z]+/', (string) $cell['r'], $match);
                $column = $this->column($match[0] ?? 'A');
                $type = (string) $cell['t'];
                $valueNodes = $cell->xpath('./*[local-name()="v"]') ?: [];
                $value = isset($valueNodes[0]) ? (string) $valueNodes[0] : '';

                if ($type === 's') {
                    $value = $shared[(int) $value] ?? '';
                } elseif ($type === 'inlineStr') {
                    $textNodes = $cell->xpath('.//*[local-name()="is"]//*[local-name()="t"]') ?: [];
                    $value = implode('', array_map(static fn ($node) => (string) $node, $textNodes));
                }
                $values[$column] = $value;
            }
            if ($values) {
                $max = max(array_keys($values));
                $matrix[$line] = array_replace(array_fill(0, $max + 1, ''), $values);
            }
        }
        ksort($matrix);
        return $matrix;
    }

    private function column(string $letters): int
    {
        $n = 0;
        foreach (str_split($letters) as $c) $n = $n * 26 + ord($c) - 64;
        return $n - 1;
    }

    private function normalize(string $v): string
    {
        $v = str_replace(['ي','ك','‌','ـ'], ['ی','ک','',''], mb_strtolower(trim($v)));
        return preg_replace('/\s+/u', ' ', $v) ?? $v;
    }

    private function digits(string $v): string
    {
        return strtr($v, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
    }

    private function number(mixed $v): ?float
    {
        $v = strtr(trim((string) $v), ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','٬'=>'','،'=>'','٫'=>'.',','=>'']);
        return $v !== '' && is_numeric($v) ? (float) $v : null;
    }

    private function header(array $headers, array $aliases): ?int
    {
        foreach ($headers as $i => $h) if (in_array($h, array_map(fn ($a) => $this->normalize($a), $aliases), true)) return $i;
        return null;
    }
}
