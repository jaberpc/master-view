<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use ZipArchive;

class VisitorImportSpreadsheetParser
{
    public function parse(string $path, string $extension): array
    {
        return in_array(strtolower($extension), ['csv', 'txt'], true)
            ? $this->readCsv($path)
            : $this->readXlsx($path);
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
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]);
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
                    $value = '';
                    foreach ($item->xpath('.//*[local-name()="t"]') ?: [] as $node) {
                        $value .= (string) $node;
                    }
                    $shared[] = $value;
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
        // XLSX worksheet elements use a default XML namespace. XPath local-name()
        // keeps parsing compatible with both namespaced and namespace-free files.
        foreach ($xml->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') ?: [] as $row) {
            $values = [];
            foreach ($row->xpath('./*[local-name()="c"]') ?: [] as $cell) {
                $reference = (string) $cell['r'];
                preg_match('/^[A-Z]+/', $reference, $match);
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
                    $values[] = '';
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
}
