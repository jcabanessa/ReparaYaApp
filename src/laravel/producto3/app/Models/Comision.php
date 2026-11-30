<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Representa las comisiones generadas para las empresas gestoras.
 */
class Comision extends Model
{
    use HasFactory;

    protected $table = 'comisiones';

    // Campos que pueden asignarse de forma masiva.
    protected $fillable = [
        'empresa_gestora_id',
        'incidencia_id',
        'importe',
        'estado',
    ];

    /**
     * Obtiene la empresa gestora a la que pertenece la comisión.
     */
    public function empresaGestora()
    {
        return $this->belongsTo(
            EmpresaGestora::class,
            'empresa_gestora_id'
        );
    }

    /**
     * Obtiene la incidencia que ha generado la comisión.
     */
    public function incidencia()
    {
        return $this->belongsTo(
            Incidencia::class,
            'incidencia_id'
        );
    }

    /**
     * Genera automáticamente la comisión B2B de una incidencia finalizada.
     *
     * La comisión se calcula aplicando el porcentaje de la empresa gestora
     * sobre el precio aplicado a la incidencia cuando fue creada.
     *
     * Si la incidencia no está finalizada, no tiene gestora o no tiene
     * un porcentaje de comisión válido, no se genera ninguna comisión.
     *
     * firstOrCreate evita generar varias comisiones para una misma incidencia.
     */
    public static function generarParaIncidencia(Incidencia $incidencia): ?self
    {
        // Solo se generan comisiones cuando el servicio está finalizado.
        if ($incidencia->estado !== 'Finalizada') {
            return null;
        }

        // Carga las relaciones necesarias si todavía no están disponibles.
        $incidencia->loadMissing([
            'especialidad',
            'empresaGestora',
            'comunidad.empresaGestora'
        ]);

        // Obtiene la gestora directamente de la incidencia o de su comunidad.
        $gestora = $incidencia->empresaGestora
            ?? $incidencia->comunidad?->empresaGestora;

        // Comprueba que exista una gestora con porcentaje de comisión.
        if (!$gestora || (float) $gestora->porcentaje_comision <= 0) {
            return null;
        }

        // Utiliza el precio histórico aplicado al crear la incidencia.
        $precioBase = (float) (
            $incidencia->precio_aplicado
            ?? $incidencia->especialidad?->precio_base
            ?? 0
        );

        if ($precioBase <= 0) {
            return null;
        }

        // Calcula el importe de la comisión y redondea a dos decimales.
        $importeComision = round(
            ($precioBase * (float) $gestora->porcentaje_comision) / 100,
            2
        );

        // Crea la comisión solamente si todavía no existe para esta incidencia.
        return self::firstOrCreate(
            [
                'incidencia_id' => $incidencia->id
            ],
            [
                'empresa_gestora_id' => $gestora->id,
                'importe' => $importeComision,
                'estado' => 'Pendiente',
            ]
        );
    }
}
