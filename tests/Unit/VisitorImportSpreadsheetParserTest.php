<?php

namespace Tests\Unit;

use App\Services\GeneralTargetSalesSpreadsheetParser;
use App\Services\ProductTargetSpreadsheetParser;
use App\Services\VisitorImportSpreadsheetParser;
use Tests\TestCase;
use ZipArchive;

class VisitorImportSpreadsheetParserTest extends TestCase
{
    private function createXlsx(array $rows): string
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('PHP zip extension is not available.');
        }

        $path = tempnam(sys_get_temp_dir(), 'spreadsheet-parser-test-');
        $zip = new ZipArchive();
        $this->assertSame(true, $zip->open($path, ZipArchive::OVERWRITE));

        $xmlRows = '';
        foreach ($rows as $rowIndex => $row) {
            $cells = '';
            foreach ($row as $columnIndex => $value) {
                $column = '';
                $number = $columnIndex + 1;
                while ($number > 0) {
                    $remainder = ($number - 1) % 26;
                    $column = chr(65 + $remainder).$column;
                    $number = intdiv($number - 1, 26);
                }
                $safe = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $cells .= '<c r="'.$column.($rowIndex + 1).'" t="inlineStr"><is><t>'.$safe.'</t></is></c>';
            }
            $xmlRows .= '<row r="'.($rowIndex + 1).'">'.$cells.'</row>';
        }

        $zip->addFromString(
            'xl/worksheets/sheet1.xml',
            '<?xml version="1.0" encoding="UTF-8"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>'.$xmlRows.'</sheetData></worksheet>'
        );
        $zip->close();

        return $path;
    }

    public function test_visitor_import_parser_reads_default_namespaced_inline_string_cells(): void
    {
        $path = $this->createXlsx([
            ['کد پرسنلی ویزیتور', 'نام'],
            ['370', 'علی'],
        ]);

        try {
            $matrix = app(VisitorImportSpreadsheetParser::class)->parse($path, 'xlsx');
            $this->assertSame(['کد پرسنلی ویزیتور', 'نام'], $matrix[0]);
            $this->assertSame(['370', 'علی'], $matrix[1]);
        } finally {
            @unlink($path);
        }
    }

    public function test_product_target_parser_reads_default_namespaced_xlsx(): void
    {
        $path = $this->createXlsx([
            ['کد ویزیتور', 'کارتن خالص (کارتن)'],
            ['370', '12'],
        ]);

        try {
            $rows = app(ProductTargetSpreadsheetParser::class)->parse($path, 'xlsx', 'carton');
            $this->assertSame('370', $rows[0]['visitor_code']);
            $this->assertSame(12.0, $rows[0]['quantity']);
        } finally {
            @unlink($path);
        }
    }

    public function test_general_target_sales_parser_reads_default_namespaced_xlsx(): void
    {
        $path = $this->createXlsx([
            ['کد ویزیتور', 'برند', 'فروش کارتن خالص'],
            ['370', 'برند نمونه', '12'],
        ]);

        try {
            $rows = app(GeneralTargetSalesSpreadsheetParser::class)->parse($path, 'xlsx');
            $this->assertSame('370', $rows[0]['visitor_code']);
            $this->assertSame('برند نمونه', $rows[0]['brand']);
            $this->assertSame(12.0, $rows[0]['carton_quantity']);
        } finally {
            @unlink($path);
        }
    }
}
