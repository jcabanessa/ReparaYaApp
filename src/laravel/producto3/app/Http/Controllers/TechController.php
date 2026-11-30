<?php

namespace App\Http\Controllers;

use App\Models\Incidencia;
use App\Models\Tecnico;
use App\Services\IncidenciaService;
use Illuminate\Http\Request;

/**
 * Gestiona la agenda y las operaciones del técnico autenticado.
 */
class TechController extends Controller
{
    /**
     * Muestra las incidencias asignadas al técnico autenticado.
     */
    public function index()
    {
        // Recupera el técnico asociado al usuario que ha iniciado sesión.
        $tecnico = Tecnico::where('usuario_id', auth()->id())
            ->firstOrFail();

        // Obtiene sus incidencias ordenadas por fecha de servicio.
        $incidencias = Incidencia::where('tecnico_id', $tecnico->id)
            ->with(['comunidad', 'especialidad', 'cliente'])
            ->orderBy('fecha_servicio', 'asc')
            ->get();

        return view('tecnico.dashboard', compact('incidencias'));
    }

    /**
     * Cambia el estado de una incidencia asignada al técnico.
     */
    public function cambiarEstado(
        Request $request,
        IncidenciaService $servicio
    ) {
        // Valida los datos recibidos del formulario.
        $datos = $request->validate([
            'incidencia_id' => 'required|integer|exists:incidencias,id',
            'nuevo_estado' => 'required|in:En curso,Finalizada',
        ]);

        // Delega las comprobaciones, el cambio de estado,
        // el historial y la generación de comisión al servicio.
        $servicio->avanzar(
            (int) $datos['incidencia_id'],
            $request->user(),
            $datos['nuevo_estado']
        );

        return redirect()
            ->back()
            ->with('success', 'Estado actualizado correctamente.');
    }
}
