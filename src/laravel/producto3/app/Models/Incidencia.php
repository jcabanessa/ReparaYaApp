<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Representa una incidencia o solicitud de servicio de ReparaYaApp.
 *
 * Contiene los datos del servicio, sus responsables,
 * su estado actual y las relaciones con el resto de entidades.
 */
class Incidencia extends Model
{
    use HasFactory;

    /**
     * Tabla asociada al modelo.
     */
    protected $table = 'incidencias';

    /**
     * Conversión automática de atributos.
     */
    protected function casts(): array
    {
        return [
            'fecha_servicio' => 'datetime',
            'finalizada_at' => 'datetime',
            'precio_aplicado' => 'decimal:2',
        ];
    }

    /**
     * Atributos que permiten asignación masiva.
     */
    protected $fillable = [
        'localizador',
        'cliente_id',
        'tecnico_id',
        'comunidad_id',
        'zona_id',
        'especialidad_id',
        'empresa_gestora_id',
        'tipo_urgencia',
        'fecha_servicio',
        'estado',
        'direccion',
        'precio_aplicado',
        'descripcion',
        'franja_horaria',
        'telefono_contacto',
        'finalizada_at',
    ];

    /**
     * Cliente que ha solicitado la incidencia.
     */
    public function cliente()
    {
        return $this->belongsTo(User::class, 'cliente_id');
    }

    /**
     * Técnico asignado a la incidencia.
     */
    public function tecnico()
    {
        return $this->belongsTo(Tecnico::class, 'tecnico_id');
    }

    /**
     * Comunidad relacionada con la incidencia.
     */
    public function comunidad()
    {
        return $this->belongsTo(Comunidad::class, 'comunidad_id');
    }

    /**
     * Especialidad del servicio solicitado.
     */
    public function especialidad()
    {
        return $this->belongsTo(Especialidad::class, 'especialidad_id');
    }

    /**
     * Comisión generada por la incidencia.
     */
    public function comision()
    {
        return $this->hasOne(Comision::class, 'incidencia_id');
    }

    /**
     * Empresa gestora asociada directamente a la incidencia.
     */
    public function empresaGestora()
    {
        return $this->belongsTo(EmpresaGestora::class, 'empresa_gestora_id');
    }

    /**
     * Historial de cambios de estado de la incidencia.
     */
    public function historial()
    {
        return $this->hasMany(HistorialEstado::class, 'incidencia_id')
            ->orderBy('created_at')
            ->orderBy('id');
    }
}
