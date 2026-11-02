<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = [
        'slug', 'name', 'description', 'vehicle_types', 'duration_minutes', 'active',
    ];

    protected function casts(): array
    {
        return [
            'vehicle_types' => 'array',
            'active' => 'boolean',
            'duration_minutes' => 'integer',
        ];
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
