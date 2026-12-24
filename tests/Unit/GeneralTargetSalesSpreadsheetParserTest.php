<?php

namespace Tests\\Unit;

use App\\Services\\GeneralTargetSalesSpreadsheetParser;
use Tests\\TestCase;

class GeneralTargetSalesSpreadsheetParserTest extends TestCase
{
    public function test_parser_reads_carton_and_coverage_columns_and_preserves_excel_row_numbers(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'gt-sales-');
        file_put_contents($path, "کد ویزیتور,برند,فروش کارتن خالص,پوشش ماه\n100,برند الف,12,30\n\n101,برند ب,7,18\n");

        try {
            $rows = app(GeneralTargetSalesSpreadsheetParser::class)->parse($path, 'csv');
        } finally {
            @unlink($path);
        }

        $this->assertCount(2, $rows);
        $this->assertSame(2, $rows[0]['line']);
        $this->assertSame(4, $rows[1]['line']);
        $this->assertSame(12.0, $rows[0]['carton_quantity']);
        $this->assertSame(30.0, $rows[0]['coverage_quantity']);
        $this->assertSame(7.0, $rows[1]['carton_quantity']);
        $this->assertSame(18.0, $rows[1]['coverage_quantity']);
    }
}
