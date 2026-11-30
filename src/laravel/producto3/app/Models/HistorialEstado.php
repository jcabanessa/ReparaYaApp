<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Representa el historial de cambios de estado de una incidencia.
 */
class HistorialEstado extends Model
{
    protected $table = 'historial_estados';

    // El modelo no utiliza las marcas created_at y updated_at automáticas.
    public $timestamps = false;

    /**
     * Campos que pueden asignarse de forma masiva.
     */
    protected $fillable = [
        'incidencia_id',
        'estado_anterior',
        'nuevo_estado',
        'usuario_id',
        'observaciones',
        'created_at',
    ];

    /**
     * Convierte la fecha de creación a un objeto datetime.
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * Obtiene el usuario que realizó el cambio de estado.
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /**
     * Obtiene la incidencia a la que pertenece este registro.
     */
    public function incidencia(): BelongsTo
    {
        return $this->belongsTo(Incidencia::class, 'incidencia_id');
    }
}
