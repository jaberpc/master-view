<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductTarget extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'distribution_company_id',
        'product_id',
        'title',
        'target_quantity',
        'reward_amount',
        'start_date',
        'end_date',
        'created_by',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'target_quantity' => 'decimal:3',
            'reward_amount' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function distributionCompany(): BelongsTo
    {
        return $this->belongsTo(DistributionCompany::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(ProductTargetVisitor::class);
    }

    public function imports(): HasMany
    {
        return $this->hasMany(ProductTargetImport::class);
    }
}
