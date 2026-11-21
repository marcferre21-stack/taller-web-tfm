<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quote extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SENT = 'sent';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUSES = [self::STATUS_DRAFT, self::STATUS_SENT, self::STATUS_ACCEPTED, self::STATUS_REJECTED];

    /** Dies hàbils mínims de validesa (RD 1457/1986, art. 14). */
    public const MIN_VALID_WEEKDAYS = 12;

    protected $fillable = [
        'reference', 'customer_id', 'vehicle_id', 'appointment_id', 'created_by',
        'status', 'issued_on', 'valid_until', 'tax_rate', 'notes',
    ];

    protected function casts(): array
    {
        return ['issued_on' => 'date:Y-m-d', 'valid_until' => 'date:Y-m-d', 'tax_rate' => 'decimal:2'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(QuoteLine::class)->orderBy('position');
    }

    /** Base imposable: suma dels imports de les línies, sense IVA. */
    public function subtotal(): float
    {
        return round($this->lines->sum(fn (QuoteLine $l) => $l->amount()), 2);
    }

    public function taxAmount(): float
    {
        return round($this->subtotal() * (float) $this->tax_rate / 100, 2);
    }

    public function total(): float
    {
        return round($this->subtotal() + $this->taxAmount(), 2);
    }
}
