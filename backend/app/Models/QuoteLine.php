<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteLine extends Model
{
    public const KINDS = ['labour', 'part', 'other'];

    protected $fillable = ['quote_id', 'position', 'kind', 'description', 'quantity', 'unit_price'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2', 'unit_price' => 'decimal:2'];
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    /** Import de la línia sense IVA. */
    public function amount(): float
    {
        return round((float) $this->quantity * (float) $this->unit_price, 2);
    }
}
