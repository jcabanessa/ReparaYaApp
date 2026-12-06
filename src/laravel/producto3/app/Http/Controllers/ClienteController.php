<?php

namespace App\Http\Controllers;

use App\Http\Requests\IncidenciaRequest;
use App\Models\Incidencia;
use App\Models\Especialidad;
use App\Services\IncidenciaService;

/**
 * Gestiona las operaciones de incidencias disponibles para los clientes.
 */
class ClienteController extends Controller
{
    /**
     * Muestra el listado de incidencias del cliente autenticado.
     */
    public function index()
    {
        $avisos = Incidencia::with('especialidad')
            ->where('cliente_id', auth()->id())
            ->orderByDesc('fecha_servicio')
            ->paginate(15);

        return view('cliente.avisos', compact('avisos'));
    }

    /**
     * Muestra el formulario para crear una nueva incidencia.
     */
    public function crear()
    {
        // Recupera las especialidades disponibles para el formulario.
        $especialidades = Especialidad::orderBy('nombre_especialidad')->get();

        return view('cliente.crear', compact('especialidades'));
    }

    /**
     * Valida y registra una nueva incidencia para el cliente autenticado.
     */
    public function store(
        IncidenciaRequest $r,
        IncidenciaService $servicio
    ) {
        // Obtiene exclusivamente los datos validados por el formulario.
        $data = $r->validated();

        // El cliente no puede elegir otro cliente ni asociar una comunidad.
        unset($data['cliente_id'], $data['comunidad_id']);

        // Delega la creación y las comprobaciones de negocio al servicio.
        $servicio->crear($data, $r->user());

        return redirect()
            ->route('cliente.avisos')
            ->with('success', 'Solicitud creada correctamente.');
    }

    /**
     * Muestra el detalle de una incidencia perteneciente al cliente.
     */
    public function show(Incidencia $incidencia)
    {
        // Impide que un cliente consulte incidencias de otros usuarios.
        abort_unless(
            (int) $incidencia->cliente_id === (int) auth()->id(),
            404
        );

        // Carga los datos relacionados necesarios para el detalle.
        $incidencia->load([
            'especialidad',
            'tecnico',
            'historial.autor',
            'comunidad'
        ]);

        return view('incidencias.detalle', compact('incidencia'));
    }

    /**
     * Solicita la cancelación de una incidencia del cliente.
     */
    public function cancelar(
        Incidencia $incidencia,
        IncidenciaService $servicio
    ) {
        // El servicio comprueba la propiedad, el estado y el plazo de cancelación.
        $servicio->cancelar($incidencia->id, auth()->user());

        return back()->with('success', 'Incidencia cancelada.');
    }
}
