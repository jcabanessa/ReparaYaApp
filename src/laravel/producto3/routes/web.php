<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\TechController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\GestoraController;
use App\Http\Controllers\IncidenciaController;
use Illuminate\Support\Facades\DB;

/*Route::get('/', function () {
    return response()->json([
        'proyecto' => env('APP_NAME'),
        'grupo' => env('GROUP_CODE'),
        'estudiante' => env('STUDENT_NAME'),
        'message' => 'Aplicación Laravel en ejecución',
        'laravel_environment' => app()->environment(),
        'version' => app()->version(),
        'php_version' => phpversion(),
        
    ]);
});*/

// 1. Ruta raíz: redirección inteligente según autenticación y rol
Route::get('/', function () {
    if (auth()->check()) {
        $rol = auth()->user()->rol;
        if ($rol === 'admin') {
            return redirect()->route('admin.dashboard');
        } elseif ($rol === 'tecnico') {
            return redirect()->route('tecnico.agenda');
        } elseif ($rol === 'gestora') {
            return redirect()->route('gestora.dashboard');
        } else {
            return redirect()->route('cliente.avisos');
        }
    }
    return redirect()->route('login');
});

Route::get('/', function () {
    return view('home');
})->name('inicio');

// 2. Rutas públicas de Autenticación y Registro
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register']);

// 3. Rutas de Perfil (Accesibles para cualquier usuario autenticado)
Route::middleware(['auth'])->group(function () {
    Route::get('/perfil', [PerfilController::class, 'index'])->name('perfil');
    Route::put('/perfil/actualizar', [PerfilController::class, 'actualizarDatos'])->name('perfil.actualizar');
    Route::put('/perfil/password', [PerfilController::class, 'actualizarPassword'])->name('perfil.password');
});

// 4. Rutas protegidas de Administrador
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/gestoras', [AdminController::class, 'gestoras'])->name('admin.gestoras');
    Route::post('/gestoras', [AdminController::class, 'storeGestora'])->name('admin.gestoras.store');
    Route::get('/calendario/{filtro?}', [AdminController::class, 'calendario'])
    ->name('admin.calendario')
    ->defaults('filtro', 'todos');
    Route::get('/liquidaciones', [AdminController::class, 'liquidaciones'])->name('admin.liquidaciones');
    Route::get('/tecnicos-servicios', function() {
        return view('admin.tecnicos_servicios');
    })->name('admin.tecnicos.servicios');
    
    Route::post('/tecnicos', [AdminController::class, 'storeTecnico'])->name('admin.tecnicos.store');
    Route::delete('/tecnicos/{tecnico}', [AdminController::class, 'destroyTecnico'])->name('admin.tecnicos.destroy');
    Route::get('/comunidades', [AdminController::class, 'comunidades'])->name('admin.comunidades');
    Route::post('/comunidades', [AdminController::class, 'storeComunidad'])->name('admin.comunidades.store');

    Route::post('/especialidades', [AdminController::class, 'storeEspecialidad'])->name('admin.especialidades.store');
});

// 5. Rutas protegidas de Técnico
Route::middleware(['auth', 'role:tecnico'])->prefix('tecnico')->group(function () {
    Route::get('/agenda', [TechController::class, 'index'])->name('tecnico.agenda');
    Route::get('/calendario/{filtro?}', [TechController::class, 'calendario'])
        ->name('tecnico.calendario')
        ->defaults('filtro', 'todos');
});

Route::middleware(['auth', 'role:particular'])->group(function () {
    Route::get('/cliente/avisos', function () {
        return view('cliente.avisos');
    })->name('cliente.avisos');
});

Route::middleware(['auth', 'role:gestora'])->prefix('gestora')->group(function () {
    Route::get('/', [GestoraController::class, 'dashboard'])->name('gestora.dashboard');
});

// Rutas generales de Incidencias protegidas por autenticación
Route::middleware(['auth'])->group(function () {
    // Creación de avisos
    Route::get('/incidencias/nueva', [IncidenciaController::class, 'create'])->name('incidencias.create');
    Route::post('/incidencias', [IncidenciaController::class, 'store'])->name('incidencias.store');

    // Panel de cliente particular
    Route::get('/cliente/avisos', [IncidenciaController::class, 'misAvisos'])->name('cliente.avisos');

    // Panel de técnico y actualización de estados
    //Route::get('/tecnico/agenda', [IncidenciaController::class, 'agendaTecnico'])->name('tecnico.agenda');
    Route::put('/incidencias/{id}/estado', [IncidenciaController::class, 'actualizarEstado'])->name('incidencias.estado');
    
    // Asignación de técnico desde administración
    Route::put('/admin/incidencias/{id}/asignar', [IncidenciaController::class, 'asignarTecnico'])->name('admin.incidencias.asignar');
});

// Función global de historial disponible en toda la aplicación
if (!function_exists('registrarHistorial')) {
    function registrarHistorial($db, $incidencia_id, $estado_anterior, $nuevo_estado, $usuario_id, $observaciones = null) {
        try {
            DB::table('historial_estados')->insert([
                'incidencia_id'   => $incidencia_id,
                'estado_anterior' => $estado_anterior,
                'nuevo_estado'    => $nuevo_estado,
                'usuario_id'      => $usuario_id,
                'observaciones'   => $observaciones,
                'created_at'      => now(),
            ]);
        } catch (\Exception $e) {
            \Log::error("Error al registrar historial: " . $e->getMessage());
        }
    }
}
