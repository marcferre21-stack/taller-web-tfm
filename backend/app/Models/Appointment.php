<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Appointment extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_DONE = 'done';

    protected $fillable = [
        'reference', 'service_id', 'customer_id', 'vehicle_id', 'date', 'time',
        'notes', 'status', 'managed_by', 'privacy_accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'privacy_accepted_at' => 'datetime',
        ];
    }

    /** Codi de cita que veu el client: C- i 8 caràcters, únic. */
    public static function newReference(): string
    {
        do {
            $reference = 'C-' . Str::upper(Str::random(8));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** Usuari (personal del taller) que ha gestionat la cita per últim cop. */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'managed_by');
    }
}
