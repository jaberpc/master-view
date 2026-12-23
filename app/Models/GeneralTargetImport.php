<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;\nuse Illuminate\Database\Eloquent\Relations\HasMany;

class GeneralTargetImport extends Model
{
    protected $fillable = [
        'general_target_id', 'uploaded_by', 'original_filename',
        'file_sha256', 'row_count', 'status', 'imported_at', 'voided_at', 'voided_by', 'void_reason',
    ];

    protected function casts(): array
    {
        return ['row_count' => 'integer', 'imported_at' => 'datetime', 'voided_at' => 'datetime'];
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(GeneralTarget::class, 'general_target_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(GeneralTargetSale::class, 'general_target_import_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}