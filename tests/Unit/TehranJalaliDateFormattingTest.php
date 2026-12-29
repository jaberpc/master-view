<?php

namespace Tests\Unit;

use Carbon\Carbon;
use Tests\TestCase;

class TehranJalaliDateFormattingTest extends TestCase
{
    public function test_visitor_date_partial_formats_utc_instants_in_tehran_persian_calendar(): void
    {
        $instant = Carbon::parse('2026-12-29 03:50:00', 'UTC');
        $timezone = 'Asia/Tehran';
        $formatter = new \IntlDateFormatter(
            'fa_IR@calendar=persian',
            \IntlDateFormatter::NONE,
            \IntlDateFormatter::NONE,
            $timezone,
            \IntlDateFormatter::TRADITIONAL,
            'yyyy/MM/dd HH:mm'
        );
        $expected = $formatter->format($instant->copy()->setTimezone($timezone));

        $rendered = trim(view('visitor.date', [
            'date' => $instant,
            'format' => 'yyyy/MM/dd HH:mm',
        ])->render());

        $this->assertNotFalse($expected);
        $this->assertSame($expected, $rendered);
    }
}
