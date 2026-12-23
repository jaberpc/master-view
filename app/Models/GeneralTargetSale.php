<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;

class GeneralTargetSale extends Model
{
    protected $fillable = ['general_target_import_id', 'visitor_id', 'quantity'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3'];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(GeneralTargetImport::class, 'general_target_import_id');
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class);
    }
}
