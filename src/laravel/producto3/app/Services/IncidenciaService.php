<?php

namespace App\Services;

use App\Models\Comunidad;
use App\Models\EmpresaGestora;
use App\Models\Especialidad;
use App\Models\HistorialEstado;
use App\Models\Incidencia;
use App\Models\Tecnico;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Gestiona las operaciones principales de las incidencias:
 * creación, cancelación, asignación, cambios de estado y edición.
 */
class IncidenciaService
{
    /**
     * Crea una incidencia y registra su estado inicial.
     */
    public function crear(array $data, User $actor): Incidencia
    {
        $fecha = Carbon::parse($data['fecha_servicio'], config('app.timezone'));

        // La fecha del servicio siempre debe ser futura.
        if ($fecha->lessThanOrEqualTo(now())) {
            throw ValidationException::withMessages([
                'fecha_servicio' => 'La cita debe ser futura.'
            ]);
        }

        // Las solicitudes estándar requieren 48 horas de antelación.
        if (
            $data['tipo_urgencia'] === 'Estándar' &&
            $fecha->lessThan(now()->addHours(48))
        ) {
            throw ValidationException::withMessages([
                'fecha_servicio' => 'Una solicitud estándar requiere al menos 48 horas de antelación.'
            ]);
        }

        // Si no se indica cliente, se utiliza el usuario autenticado.
        $clienteId = (int) ($data['cliente_id'] ?? $actor->id);
        $cliente = User::findOrFail($clienteId);

        // Solo los usuarios particulares pueden ser clientes de una incidencia.
        if ($cliente->rol !== 'particular') {
            throw ValidationException::withMessages([
                'cliente_id' => 'Selecciona un cliente particular.'
            ]);
        }

        // Un particular solamente puede crear incidencias para sí mismo.
        if ($actor->rol === 'particular' && $clienteId !== (int) $actor->id) {
            throw new AuthorizationException();
        }

        // Roles autorizados para crear incidencias.
        if (!in_array($actor->rol, ['particular', 'admin', 'gestora'], true)) {
            throw new AuthorizationException();
        }

        $comunidad = null;
        $gestora = null;

        // Recupera la comunidad y su empresa gestora, si se ha indicado.
        if (!empty($data['comunidad_id'])) {
            $comunidad = Comunidad::with('gestora')
                ->findOrFail((int) $data['comunidad_id']);

            $gestora = $comunidad->gestora;
        }

        // Una gestora solamente puede crear incidencias para comunidades propias.
        if ($actor->rol === 'gestora') {
            if (
                !$comunidad ||
                !$gestora ||
                (int) $gestora->usuario_id !== (int) $actor->id
            ) {
                throw new AuthorizationException(
                    'Comunidad ajena a tu gestora.'
                );
            }
        } elseif ($actor->rol === 'particular' && $comunidad) {
            // Los particulares no pueden crear incidencias asociadas a comunidades.
            throw new AuthorizationException();
        }

        // Comprueba que la especialidad seleccionada existe.
        $especialidad = Especialidad::findOrFail(
            (int) $data['especialidad_id']
        );

        return DB::transaction(function () use (
            $data,
            $actor,
            $clienteId,
            $fecha,
            $comunidad,
            $gestora,
            $especialidad
        ) {
            // Genera un localizador único para la incidencia.
            for ($n = 0; $n < 25; $n++) {
                $codigo = 'REP-' . now()->year . '-' .
                    str_pad(
                        (string) random_int(0, 9999),
                        4,
                        '0',
                        STR_PAD_LEFT
                    );

                // Evita insertar un localizador que ya exista.
                if (Incidencia::where('localizador', $codigo)->exists()) {
                    continue;
                }

                try {
                    $inc = Incidencia::create([
                        'localizador' => $codigo,
                        'cliente_id' => $clienteId,
                        'especialidad_id' => $especialidad->id,
                        'descripcion' => $data['descripcion'],
                        'direccion' => $data['direccion'],
                        'fecha_servicio' => $fecha,
                        'franja_horaria' => $data['franja_horaria'],
                        'telefono_contacto' => $data['telefono_contacto'],
                        'tipo_urgencia' => $data['tipo_urgencia'],
                        'estado' => 'Pendiente',
                        'precio_aplicado' => $especialidad->precio_base,
                        'comunidad_id' => $comunidad?->id,
                        'empresa_gestora_id' => $gestora?->id,
                    ]);
                } catch (QueryException $e) {
                    // Si el localizador ya existe, se intenta generar otro.
                    if ($e->getCode() === '23000') {
                        continue;
                    }

                    throw $e;
                }

                // Registra el estado inicial en el historial.
                $this->registrar(
                    $inc,
                    null,
                    'Pendiente',
                    $actor,
                    'Creación de incidencia'
                );

                return $inc;
            }

            throw ValidationException::withMessages([
                'general' => 'No se ha podido generar un localizador único.'
            ]);
        });
    }

    /**
     * Cancela una incidencia si el usuario tiene permisos y cumple los plazos.
     */
    public function cancelar(int $id, User $actor): void
    {
        DB::transaction(function () use ($id, $actor) {
            $inc = Incidencia::lockForUpdate()->findOrFail($id);

            // Solo se pueden cancelar incidencias pendientes o asignadas.
            if (!in_array($inc->estado, ['Pendiente', 'Asignada'], true)) {
                throw ValidationException::withMessages([
                    'estado' => 'No se puede cancelar una incidencia iniciada o cerrada.'
                ]);
            }

            if ($actor->rol === 'particular') {
                // El particular solo puede cancelar sus propias incidencias.
                if ((int) $inc->cliente_id !== (int) $actor->id) {
                    throw new AuthorizationException();
                }

                // El cliente necesita más de 48 horas de antelación.
                if ($inc->fecha_servicio->lessThanOrEqualTo(now()->addHours(48))) {
                    throw ValidationException::withMessages([
                        'estado' => 'La cancelación del cliente exige MÁS de 48 horas.'
                    ]);
                }
            } elseif ($actor->rol === 'gestora') {
                // Comprueba que la incidencia pertenece a la gestora autenticada.
                $gestora = EmpresaGestora::where(
                    'usuario_id',
                    $actor->id
                )->firstOrFail();

                if ((int) $inc->empresa_gestora_id !== (int) $gestora->id) {
                    throw new AuthorizationException();
                }

                // La gestora también necesita más de 48 horas.
                if ($inc->fecha_servicio->lessThanOrEqualTo(now()->addHours(48))) {
                    throw ValidationException::withMessages([
                        'estado' => 'La cancelación exige MÁS de 48 horas.'
                    ]);
                }
            } elseif ($actor->rol !== 'admin') {
                // Cualquier otro rol carece de permisos para cancelar.
                throw new AuthorizationException();
            }

            $old = $inc->estado;

            $inc->update([
                'estado' => 'Cancelada'
            ]);

            // Guarda el cambio en el historial.
            $this->registrar(
                $inc,
                $old,
                'Cancelada',
                $actor,
                'Cancelación autorizada'
            );
        });
    }

    /**
     * Asigna una incidencia a un técnico desde administración.
     */
    public function asignar(int $id, int $tecnicoId, User $actor): void
    {
        // Solo los administradores pueden asignar técnicos.
        if ($actor->rol !== 'admin') {
            throw new AuthorizationException();
        }

        DB::transaction(function () use ($id, $tecnicoId, $actor) {
            $inc = Incidencia::lockForUpdate()->findOrFail($id);

            // Solo se asignan incidencias pendientes o ya asignadas.
            if (!in_array($inc->estado, ['Pendiente', 'Asignada'], true)) {
                throw ValidationException::withMessages([
                    'estado' => 'La incidencia no admite asignación.'
                ]);
            }

            $tecnico = Tecnico::findOrFail($tecnicoId);

            // El técnico debe estar disponible y tener la especialidad adecuada.
            if (
                !$tecnico->disponible ||
                (int) $tecnico->especialidad_id !== (int) $inc->especialidad_id
            ) {
                throw ValidationException::withMessages([
                    'tecnico_id' => 'Técnico no disponible o de otra especialidad.'
                ]);
            }

            $old = $inc->estado;

            $inc->update([
                'tecnico_id' => $tecnico->id,
                'estado' => 'Asignada'
            ]);

            // Registra la asignación en el historial.
            $this->registrar(
                $inc,
                $old,
                'Asignada',
                $actor,
                'Asignado a ' . $tecnico->nombre_completo
            );
        });
    }

    /**
     * Permite al técnico avanzar una incidencia por las transiciones autorizadas.
     */
    public function avanzar(int $id, User $actor, string $nuevo): void
    {
        // Solo los técnicos pueden cambiar estos estados.
        if ($actor->rol !== 'tecnico') {
            throw new AuthorizationException();
        }

        DB::transaction(function () use ($id, $actor, $nuevo) {
            $inc = Incidencia::lockForUpdate()->findOrFail($id);

            // Obtiene el registro de técnico asociado al usuario autenticado.
            $tecnico = Tecnico::where(
                'usuario_id',
                $actor->id
            )->firstOrFail();

            // El técnico solo puede modificar sus propias incidencias.
            if ((int) $inc->tecnico_id !== (int) $tecnico->id) {
                throw new AuthorizationException(
                    'Esta incidencia corresponde a otro técnico.'
                );
            }

            // Define las únicas transiciones de estado permitidas.
            $transiciones = [
                'Asignada' => 'En curso',
                'En curso' => 'Finalizada'
            ];

            if (($transiciones[$inc->estado] ?? null) !== $nuevo) {
                throw ValidationException::withMessages([
                    'estado' => 'Transición de estado prohibida.'
                ]);
            }

            $old = $inc->estado;
            $inc->estado = $nuevo;

            // Guarda la fecha de finalización cuando corresponda.
            if ($nuevo === 'Finalizada') {
                $inc->finalizada_at = now();
            }

            $inc->save();

            // Registra el cambio de estado.
            $this->registrar(
                $inc,
                $old,
                $nuevo,
                $actor,
                'Cambio realizado por técnico'
            );

            // Al finalizar, genera la comisión correspondiente.
            if ($nuevo === 'Finalizada') {
                app(ComisionService::class)->generar($inc);
            }
        });
    }

    /**
     * Permite al administrador editar los datos de una incidencia no iniciada.
     */
    public function editar(int $id, array $data, User $actor): void
    {
        // Solo los administradores pueden editar incidencias.
        if ($actor->rol !== 'admin') {
            throw new AuthorizationException();
        }

        DB::transaction(function () use ($id, $data, $actor) {
            $inc = Incidencia::lockForUpdate()->findOrFail($id);

            // Las incidencias iniciadas o cerradas no se pueden editar.
            if (!in_array($inc->estado, ['Pendiente', 'Asignada'], true)) {
                throw ValidationException::withMessages([
                    'estado' => 'La incidencia iniciada o cerrada está bloqueada.'
                ]);
            }

            $fecha = Carbon::parse($data['fecha_servicio']);

            // Valida la fecha y la antelación según el tipo de urgencia.
            if (
                $fecha->lessThanOrEqualTo(now()) ||
                (
                    $data['tipo_urgencia'] === 'Estándar' &&
                    $fecha->lessThan(now()->addHours(48))
                )
            ) {
                throw ValidationException::withMessages([
                    'fecha_servicio' => 'La fecha no cumple la antelación requerida.'
                ]);
            }

            // No permite cambiar la especialidad si ya hay un técnico asignado.
            if (
                $inc->estado === 'Asignada' &&
                (int) $inc->especialidad_id !== (int) $data['especialidad_id']
            ) {
                throw ValidationException::withMessages([
                    'especialidad_id' => 'Desasigna primero al técnico.'
                ]);
            }

            // Actualiza únicamente los campos permitidos.
            $inc->update(
                collect($data)->only([
                    'especialidad_id',
                    'descripcion',
                    'direccion',
                    'fecha_servicio',
                    'franja_horaria',
                    'telefono_contacto',
                    'tipo_urgencia'
                ])->all()
            );

            // Registra la edición en el historial sin cambiar el estado.
            $this->registrar(
                $inc,
                $inc->estado,
                $inc->estado,
                $actor,
                'Edición de datos por administrador'
            );
        });
    }

    /**
     * Registra los cambios de estado y las operaciones en el historial.
     */
    private function registrar(
        Incidencia $inc,
        ?string $desde,
        string $hasta,
        User $actor,
        string $nota
    ): void {
        HistorialEstado::create([
            'incidencia_id' => $inc->id,
            'estado_anterior' => $desde,
            'nuevo_estado' => $hasta,
            'usuario_id' => $actor->id,
            'observaciones' => $nota,
            'created_at' => now()
        ]);
    }
}
