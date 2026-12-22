<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GeneralTarget extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title', 'distribution_company_id', 'target_type', 'status',
        'created_by', 'finalized_by', 'finalized_at',
    ];

    protected function casts(): array
    {
        return ['finalized_at' => 'datetime'];
    }

    public function distributionCompany(): BelongsTo
    {
        return $this->belongsTo(DistributionCompany::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(GeneralTargetVisitor::class);
    }

    public function imports(): HasMany
    {
        return $this->hasMany(GeneralTargetImport::class);
    }
}