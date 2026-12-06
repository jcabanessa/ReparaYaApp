<?php

namespace App\Http\Controllers;

use App\Http\Requests\IncidenciaRequest;
use App\Models\Incidencia;
use App\Models\User;
use App\Models\EmpresaGestora;
use App\Models\Comision;
use App\Models\Comunidad;
use App\Models\Especialidad;
use App\Models\Tecnico;
use App\Services\IncidenciaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Gestiona las operaciones del panel de administración.
 */
class AdminController extends Controller
{
    /**
     * Muestra el panel principal de administración.
     */
    public function index()
    {
        $totalIncidencias = Incidencia::count();
        $totalTecnicos = User::where('rol', 'tecnico')->count();

        return view(
            'admin.dashboard',
            compact('totalIncidencias', 'totalTecnicos')
        );
    }

    /**
     * Acceso alternativo al panel principal.
     */
    public function dashboard()
    {
        return $this->index();
    }

    /**
     * Asigna un técnico a una incidencia utilizando el servicio central.
     */
    public function asignarTecnico(
        Request $request,
        IncidenciaService $servicio
    ) {
        $datos = $request->validate([
            'incidencia_id' => 'required|integer|exists:incidencias,id',
            'tecnico_id' => 'required|integer|exists:tecnicos,id',
        ]);

        $servicio->asignar(
            (int) $datos['incidencia_id'],
            (int) $datos['tecnico_id'],
            $request->user()
        );

        return redirect()
            ->route('admin.calendario')
            ->with('success', 'Técnico asignado correctamente.');
    }

    /**
     * Muestra el listado de empresas gestoras.
     */
    public function gestoras()
    {
        $empresas = EmpresaGestora::with('usuario')
            ->orderBy('nombre', 'asc')
            ->get();

        return view('admin.empresas_gestoras', compact('empresas'));
    }

    /**
     * Registra una empresa gestora y su usuario de acceso.
     */
    public function storeGestora(Request $request)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'cif' => ['required', 'string', 'max:20', 'unique:empresas_gestoras,cif'],
            'porcentaje_comision' => ['required', 'numeric', 'min:0', 'max:100'],
            'nombre_usuario' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:usuarios,email'],
            'password' => ['required', 'string', 'min:6'],
            'telefono' => ['nullable', 'string', 'max:20'],
        ]);

        try {
            DB::beginTransaction();

            // Crea el usuario que utilizará la empresa gestora.
            $usuario = User::create([
                'nombre' => $request->nombre,
                'email' => $request->email,
                'telefono' => $request->telefono,
                'password' => Hash::make($request->password),
                'rol' => 'gestora',
            ]);

            // Crea la empresa y la vincula con su usuario.
            EmpresaGestora::create([
                'usuario_id' => $usuario->id,
                'nombre' => $request->nombre,
                'cif' => $request->cif,
                'porcentaje_comision' => $request->porcentaje_comision,
            ]);

            DB::commit();

            return redirect()
                ->route('admin.gestoras')
                ->with(
                    'success',
                    'Empresa gestora y usuario de acceso creados correctamente.'
                );

        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors([
                    'error' => 'Error al registrar la empresa gestora: ' . $e->getMessage()
                ]);
        }
    }

    /**
     * Muestra y filtra las incidencias registradas.
     */
    public function incidencias(Request $r)
    {
        $q = Incidencia::with([
            'cliente',
            'especialidad',
            'comunidad',
            'tecnico'
        ]);

        if ($r->filled('estado')) {
            $q->where('estado', $r->query('estado'));
        }

        $avisos = $q->orderByDesc('fecha_servicio')
            ->paginate(20)
            ->withQueryString();

        $tecnicos = Tecnico::with('especialidad')
            ->where('disponible', true)
            ->get();

        return view('admin.incidencias', compact('avisos', 'tecnicos'));
    }

    /**
     * Muestra el formulario para crear una incidencia desde administración.
     */
    public function nueva()
    {
        $especialidades = Especialidad::all();
        $clientes = User::where('rol', 'particular')->get();

        return view('admin.nueva', compact('especialidades', 'clientes'));
    }

    /**
     * Registra una incidencia desde administración.
     */
    public function guardar(
        IncidenciaRequest $r,
        IncidenciaService $service
    ) {
        $service->crear($r->validated(), $r->user());

        return redirect()
            ->route('admin.incidencias')
            ->with('success', 'Incidencia creada.');
    }

    /**
     * Muestra el detalle completo de una incidencia.
     */
    public function ver(Incidencia $incidencia)
    {
        $incidencia->load([
            'cliente',
            'especialidad',
            'comunidad',
            'tecnico',
            'historial.autor'
        ]);

        return view('incidencias.detalle', compact('incidencia'));
    }

    /**
     * Muestra el formulario de edición de una incidencia.
     */
    public function editar(Incidencia $incidencia)
    {
        // Solo se pueden editar incidencias pendientes o asignadas.
        abort_unless(
            in_array($incidencia->estado, ['Pendiente', 'Asignada'], true),
            403
        );

        $especialidades = Especialidad::all();

        return view('admin.editar', compact('incidencia', 'especialidades'));
    }

    /**
     * Actualiza los datos de una incidencia.
     */
    public function actualizar(
        IncidenciaRequest $r,
        Incidencia $incidencia,
        IncidenciaService $service
    ) {
        $service->editar(
            $incidencia->id,
            $r->validated(),
            $r->user()
        );

        return redirect()
            ->route('admin.incidencias')
            ->with('success', 'Incidencia actualizada.');
    }

    /**
     * Asigna un técnico a una incidencia.
     */
    public function asignar(
        Request $r,
        Incidencia $incidencia,
        IncidenciaService $service
    ) {
        $datos = $r->validate([
            'tecnico_id' => 'required|integer|exists:tecnicos,id'
        ]);

        $service->asignar(
            $incidencia->id,
            (int) $datos['tecnico_id'],
            $r->user()
        );

        return back()->with('success', 'Técnico asignado.');
    }

    /**
     * Cancela una incidencia desde administración.
     */
    public function cancelar(
        Incidencia $incidencia,
        IncidenciaService $service
    ) {
        $service->cancelar(
            $incidencia->id,
            auth()->user()
        );

        return back()->with('success', 'Incidencia cancelada.');
    }

    /**
     * Muestra el calendario de incidencias.
     */
    public function calendario()
    {
        $eventos = Incidencia::with('especialidad')
            ->get()
            ->map(fn ($i) => [
                'id' => $i->id,
                'title' => $i->localizador . ' · ' .
                    $i->estado . ' · ' .
                    $i->especialidad?->nombre_especialidad,
                'start' => $i->fecha_servicio?->toIso8601String(),
                'urgencia' => $i->tipo_urgencia,
                'estado' => $i->estado,
                'url' => route('admin.ver', $i),
            ]);

        return view('admin.calendario', compact('eventos'));
    }

    /**
     * Muestra las comunidades y las empresas gestoras.
     */
    public function comunidades()
    {
        $gestoras = EmpresaGestora::orderBy('nombre')->get();

        $comunidades = Comunidad::with('empresaGestora')
            ->orderBy('nombre')
            ->get();

        return view(
            'admin.cinthia_comunidades',
            compact('gestoras', 'comunidades')
        );
    }

    /**
     * Registra una nueva comunidad.
     */
    public function storeComunidad(Request $r)
    {
        $datos = $r->validate([
            'empresa_gestora_id' => 'required|integer|exists:empresas_gestoras,id',
            'nombre' => 'required|string|max:150',
            'direccion' => 'required|string|max:255',
            'zona' => 'required|string|max:80',
        ]);

        Comunidad::create($datos);

        return redirect()
            ->route('admin.comunidades')
            ->with('success', 'Comunidad creada.');
    }

    /**
     * Actualiza los datos de una comunidad.
     */
    public function actualizarComunidad(Request $r, Comunidad $comunidad)
    {
        $datos = $r->validate([
            'nombre' => 'required|string|max:150',
            'direccion' => 'required|string|max:255',
            'zona' => 'required|string|max:80',
        ]);

        $comunidad->update($datos);

        return redirect()
            ->route('admin.comunidades')
            ->with('success', 'Comunidad actualizada.');
    }

    /**
     * Muestra las comisiones y los importes agrupados por mes.
     */
    public function liquidaciones(Request $r)
    {
        $gestoras = EmpresaGestora::orderBy('nombre')->get();

        $id = $r->filled('gestora_id')
            ? (int) $r->query('gestora_id')
            : null;

        $q = Comision::with([
            'incidencia.comunidad',
            'incidencia.especialidad',
            'empresaGestora'
        ])->whereHas('incidencia', function ($q) {
            $q->where('estado', 'Finalizada');
        });

        if ($id !== null) {
            $q->where('empresa_gestora_id', $id);
        }

        $comisiones = $q->get()->sortByDesc(function ($c) {
            return $c->incidencia?->finalizada_at
                ?? $c->incidencia?->updated_at
                ?? $c->created_at;
        });

        // Agrupa las comisiones por mes de finalización.
        $porMes = $comisiones->groupBy(function ($c) {
            $fecha = $c->incidencia?->finalizada_at
                ?? $c->incidencia?->updated_at
                ?? $c->created_at;

            return $fecha
                ? \Carbon\Carbon::parse($fecha)->format('Y-m')
                : 'Sin fecha';
        })->map(function ($g) {
            return [
                'servicios' => $g->count(),
                'importe' => $g->sum(fn ($c) => (float) $c->importe)
            ];
        });

        $total = $comisiones->sum(fn ($c) => (float) $c->importe);

        return view(
            'admin.cinthia_liquidaciones',
            compact('gestoras', 'id', 'comisiones', 'porMes', 'total')
        );
    }
}
