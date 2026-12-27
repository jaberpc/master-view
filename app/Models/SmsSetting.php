<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsSetting extends Model
{
    protected $fillable = [
        'provider',
        'username',
        'api_key',
        'pattern_code',
        'welcome_sender_number',
        'welcome_message_template',
        'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'is_enabled' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1], [
            'provider' => 'melipayamak',
            'is_enabled' => false,
        ]);
    }

    public function hasCredentials(): bool
    {
        return filled($this->username) && filled($this->api_key) && filled($this->pattern_code);
    }
}
