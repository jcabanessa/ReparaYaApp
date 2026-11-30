<?php

namespace App\Services;

use App\Models\Comision;
use App\Models\Incidencia;

/**
 * Gestiona la generación de comisiones asociadas a incidencias finalizadas.
 */
class ComisionService
{
    /**
     * Genera la comisión correspondiente a una incidencia.
     *
     * El cálculo y la creación se delegan al método del modelo Comision.
     *
     * @param Incidencia $incidencia Incidencia que se ha finalizado.
     * @return Comision|null Comisión generada o null si no corresponde.
     */
    public function generar(Incidencia $incidencia): ?Comision
    {
        return Comision::generarParaIncidencia($incidencia);
    }
}
