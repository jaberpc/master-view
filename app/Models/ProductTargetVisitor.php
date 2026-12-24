<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductTargetVisitor extends Model
{
    protected $fillable = ['product_target_id', 'visitor_id', 'target_quantity'];

    protected function casts(): array
    {
        return ['target_quantity' => 'decimal:3'];
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(ProductTarget::class, 'product_target_id');
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class);
    }
}
