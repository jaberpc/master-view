<?php
namespace App\Services;
class VisitorLoginIdentity {
 public static function digits(string $v): string { return strtr(trim($v), ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']); }
 public static function mobile(string $v): string { $v=self::digits($v); if(str_starts_with($v,'+98'))$v='0'.substr($v,3);elseif(str_starts_with($v,'0098'))$v='0'.substr($v,4);elseif(str_starts_with($v,'98')&&strlen($v)===12)$v='0'.substr($v,2);return $v; }
 public static function hash(string $v): string { return hash_hmac('sha256',self::mobile($v),(string)config('app.key')); }
 public static function nationalIdHash(string $v): string { return hash_hmac('sha256',self::digits($v),(string)config('app.key')); }
}