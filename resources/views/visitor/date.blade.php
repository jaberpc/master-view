@php
$timezone = 'Asia/Tehran';
$formatter = new \\IntlDateFormatter(
    'fa_IR@calendar=persian',
    \\IntlDateFormatter::NONE,
    \\IntlDateFormatter::NONE,
    $timezone,
    \\IntlDateFormatter::TRADITIONAL,
    $format ?? 'd MMMM y'
);
$text = $formatter->format($date->copy()->setTimezone($timezone));

if ($text === false) {
    throw new \\RuntimeException('Unable to format the date using the Persian calendar.');
}
@endphp
{{ $text }}
