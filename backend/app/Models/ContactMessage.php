<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Formulari de contacte enviat des del web públic. */
class ContactMessage extends Model
{
    public const STATUS_NEW = 'new';
    public const STATUS_READ = 'read';
    public const STATUS_DONE = 'done';
    public const STATUSES = [self::STATUS_NEW, self::STATUS_READ, self::STATUS_DONE];

    /** Què necessita la persona: valor => etiqueta. */
    public const TOPICS = [
        'cita' => 'Cita prèvia',
        'pressupost' => 'Pressupost',
        'consulta' => 'Consulta',
        'reclamacio' => 'Reclamació',
        'altres' => 'Altres',
    ];

    protected $fillable = [
        'name', 'email', 'phone', 'topic', 'message', 'extra', 'status', 'handled_by', 'privacy_accepted_at',
    ];

    protected function casts(): array
    {
        return ['privacy_accepted_at' => 'datetime'];
    }

    /** Usuari del personal que l'ha gestionat per últim cop. */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
