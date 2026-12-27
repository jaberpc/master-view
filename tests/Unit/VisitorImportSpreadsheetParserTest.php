<?php

namespace Tests\Unit;

use App\Services\VisitorImportSpreadsheetParser;
use Tests\TestCase;
use ZipArchive;

class VisitorImportSpreadsheetParserTest extends TestCase
{
    public function test_xlsx_parser_reads_default_namespaced_inline_string_cells(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('PHP zip extension is not available.');
        }

        $path = tempnam(sys_get_temp_dir(), 'visitor-xlsx-test-');
        $zip = new ZipArchive();
        $this->assertSame(true, $zip->open($path, ZipArchive::OVERWRITE));
        $zip->addFromString(
            'xl/worksheets/sheet1.xml',
            '<?xml version="1.0" encoding="UTF-8"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>'
            .'<row r="1"><c r="A1" t="inlineStr"><is><t>کد پرسنلی ویزیتور</t></is></c><c r="B1" t="inlineStr"><is><t>نام</t></is></c></row>'
            .'<row r="2"><c r="A2" t="inlineStr"><is><t>370</t></is></c><c r="B2" t="inlineStr"><is><t>علی</t></is></c></row>'
            .'</sheetData></worksheet>'
        );
        $zip->close();

        try {
            $matrix = app(VisitorImportSpreadsheetParser::class)->parse($path, 'xlsx');
            $this->assertSame(['کد پرسنلی ویزیتور', 'نام'], $matrix[0]);
            $this->assertSame(['370', 'علی'], $matrix[1]);
        } finally {
            @unlink($path);
        }
    }
}
