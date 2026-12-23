<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneralTargetVisitor extends Model
{
    protected $fillable = ['general_target_id', 'visitor_id', 'target_cartons', 'is_active'];

    protected function casts(): array
    {
        return ['target_cartons' => 'decimal:3', 'is_active' => 'boolean'];
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(GeneralTarget::class, 'general_target_id');
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class);
    }
}