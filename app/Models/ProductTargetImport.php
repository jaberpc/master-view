<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductTargetImport extends Model
{
    protected $fillable = [
        'product_target_id', 'uploaded_by', 'original_filename', 'file_sha256',
        'status', 'row_count', 'imported_at', 'replaced_at', 'error_summary',
        'voided_at', 'voided_by', 'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'row_count' => 'integer',
            'imported_at' => 'datetime',
            'replaced_at' => 'datetime',
            'voided_at' => 'datetime',
            'error_summary' => 'array',
        ];
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(ProductTarget::class, 'product_target_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(ProductTargetSale::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
