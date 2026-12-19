<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Visitor extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'distribution_company_id',
        'province_id',
        'visitor_code',
        'first_name',
        'last_name',
        'national_id',
        'mobile_number',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'national_id' => 'encrypted',
            'mobile_number' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    public function distributionCompany(): BelongsTo
    {
        return $this->belongsTo(DistributionCompany::class);
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function productTargetSales(): HasMany
    {
        return $this->hasMany(ProductTargetSale::class);
    }
}
