<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitorLoginOtp extends Model
{
    protected $fillable = ['visitor_id', 'code_hash', 'expires_at', 'consumed_at', 'attempts'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'consumed_at' => 'datetime', 'attempts' => 'integer'];
    }
}
