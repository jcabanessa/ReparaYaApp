<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\TechController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\GestoraController;
use App\Http\Controllers\Admin\EspecialidadController;
use App\Http\Controllers\Admin\TecnicoController;
use App\Http\Controllers\Api\ServicioZonaController;

/*
|--------------------------------------------------------------------------
| Ruta principal
|--------------------------------------------------------------------------
|
| Redirige al usuario autenticado al espacio correspondiente a su rol.
|
*/

Route::get('/', function () {
    if (!auth()->check()) {
        return redirect()->route('login');
    }

    $rol = auth()->user()->rol;

    if ($rol === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    if ($rol === 'tecnico') {
        return redirect()->route('tecnico.agenda');
    }

    if ($rol === 'gestora') {
        return redirect()->route('gestora.dashboard');
    }

    return redirect()->route('cliente.avisos');
});

/*
|--------------------------------------------------------------------------
| Autenticación y registro
|--------------------------------------------------------------------------
*/

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register']);

/*
|--------------------------------------------------------------------------
| Perfil de usuario
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {
    Route::get('/perfil', [PerfilController::class, 'index'])->name('perfil');

    Route::put('/perfil/actualizar', [PerfilController::class, 'actualizarDatos'])
        ->name('perfil.actualizar');

    Route::put('/perfil/password', [PerfilController::class, 'actualizarPassword'])
        ->name('perfil.password');
});

/*
|--------------------------------------------------------------------------
| Administración
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/', [AdminController::class, 'dashboard'])
            ->name('dashboard');

        Route::get('/gestoras', [AdminController::class, 'gestoras'])
            ->name('gestoras');

        Route::post('/gestoras', [AdminController::class, 'storeGestora'])
            ->name('gestoras.store');

        Route::get('/calendario', [AdminController::class, 'calendario'])
            ->name('calendario');

        // Gestión de especialidades.
        Route::resource('especialidades', EspecialidadController::class)
            ->except(['create', 'show', 'edit'])
            ->parameters(['especialidades' => 'especialidad'])
            ->names('especialidades');

        // Gestión de técnicos.
        Route::resource('tecnicos', TecnicoController::class)
            ->except(['create', 'show', 'edit'])
            ->parameters(['tecnicos' => 'tecnico'])
            ->names('tecnicos');

        // Gestión de incidencias.
        Route::get('/incidencias', [AdminController::class, 'incidencias'])
            ->name('incidencias');

        Route::get('/incidencias/nueva', [AdminController::class, 'nueva'])
            ->name('nueva');

        Route::post('/incidencias/nueva', [AdminController::class, 'guardar'])
            ->name('guardar');

        Route::get('/incidencias/{incidencia}', [AdminController::class, 'ver'])
            ->name('ver');

        Route::get('/incidencias/{incidencia}/editar', [AdminController::class, 'editar'])
            ->name('editar');

        Route::put('/incidencias/{incidencia}', [AdminController::class, 'actualizar'])
            ->name('actualizar');

        Route::post('/incidencias/{incidencia}/asignar', [AdminController::class, 'asignar'])
            ->name('asignar');

        Route::post('/incidencias/{incidencia}/cancelar', [AdminController::class, 'cancelar'])
            ->name('cancelar');

        // Gestión de comunidades.
        Route::get('/comunidades', [AdminController::class, 'comunidades'])
            ->name('comunidades');

        Route::post('/comunidades', [AdminController::class, 'storeComunidad'])
            ->name('comunidades.store');

        Route::put('/comunidades/{comunidad}', [AdminController::class, 'actualizarComunidad'])
            ->name('comunidades.update');

        // Liquidaciones.
        Route::get('/liquidaciones', [AdminController::class, 'liquidaciones'])
            ->name('liquidaciones');
    });

/*
|--------------------------------------------------------------------------
| Espacio del técnico
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:tecnico'])
    ->prefix('tecnico')
    ->name('tecnico.')
    ->group(function () {

        // Muestra las incidencias asignadas al técnico autenticado.
        Route::get('/agenda', [TechController::class, 'index'])
            ->name('agenda');

        // Permite avanzar el estado de una incidencia.
        Route::post('/incidencias/estado', [TechController::class, 'cambiarEstado'])
            ->name('incidencias.estado');
    });

/*
|--------------------------------------------------------------------------
| Espacio del cliente particular
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:particular'])
    ->prefix('cliente')
    ->name('cliente.')
    ->group(function () {

        Route::get('/avisos', [ClienteController::class, 'index'])
            ->name('avisos');

        Route::get('/nueva', [ClienteController::class, 'crear'])
            ->name('crear');

        Route::post('/nueva', [ClienteController::class, 'store'])
            ->name('store');

        Route::get('/avisos/{incidencia}', [ClienteController::class, 'show'])
            ->name('ver');

        Route::post('/avisos/{incidencia}/cancelar', [ClienteController::class, 'cancelar'])
            ->name('cancelar');
    });

/*
|--------------------------------------------------------------------------
| Espacio de la empresa gestora
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:gestora'])
    ->prefix('gestora')
    ->name('gestora.')
    ->group(function () {

        Route::get('/', [GestoraController::class, 'dashboard'])
            ->name('dashboard');

        Route::get('/liquidaciones', [GestoraController::class, 'liquidaciones'])
            ->name('liquidaciones');
    });

/*
|--------------------------------------------------------------------------
| Servicio web REST
|--------------------------------------------------------------------------
*/

// Devuelve los servicios y zonas disponibles en formato JSON.
Route::get('/api/servicios/zonas', [ServicioZonaController::class, 'index'])
    ->name('api.servicios.zonas');
