<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitorAuthSetting extends Model
{
    protected $fillable = ['default_password_hash', 'is_enabled'];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean'];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1], ['is_enabled' => false]);
    }
}
