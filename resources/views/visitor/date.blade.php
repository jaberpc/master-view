@php
$timezone = 'Asia/Tehran';
if (class_exists(\\IntlDateFormatter::class)) {
    $formatter = new \\IntlDateFormatter('fa_IR@calendar=persian', \\IntlDateFormatter::NONE, \\IntlDateFormatter::NONE, $timezone, \\IntlDateFormatter::TRADITIONAL, $format ?? 'd MMMM y');
    $text = $formatter->format($date->copy()->setTimezone($timezone)->toDateTime());
} else {
    $text = $date->copy()->setTimezone($timezone)->format('Y-m-d');
}
@endphp
{{ $text }}
