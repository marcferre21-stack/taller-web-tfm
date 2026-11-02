<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_DONE = 'done';

    protected $fillable = [
        'reference', 'service_id', 'vehicle_type', 'plate', 'vehicle_model',
        'date', 'time', 'name', 'email', 'phone', 'notes', 'status', 'privacy_accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'privacy_accepted_at' => 'datetime',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
