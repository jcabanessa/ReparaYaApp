<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida los datos recibidos al crear o editar una incidencia.
 */
class IncidenciaRequest extends FormRequest
{
    /**
     * Comprueba qué usuarios pueden enviar este formulario.
     */
    public function authorize(): bool
    {
        return auth()->check()
            && in_array(
                auth()->user()->rol,
                ['particular', 'gestora', 'admin'],
                true
            );
    }

    /**
     * Define las reglas de validación de los campos de la incidencia.
     */
    public function rules(): array
    {
        return [
            // Cliente y comunidad son opcionales según el tipo de usuario.
            'cliente_id' => 'nullable|integer|exists:usuarios,id',
            'comunidad_id' => 'nullable|integer|exists:comunidades,id',

            // Especialidad y datos del servicio.
            'especialidad_id' => 'required|integer|exists:especialidades,id',
            'fecha_servicio' => 'required|date',
            'franja_horaria' => 'required|string|max:50',

            // Datos de contacto.
            'telefono_contacto' => 'required|string|min:6|max:20',

            // Descripción y dirección del servicio.
            'descripcion' => 'required|string|min:10|max:5000',
            'direccion' => 'required|string|min:5|max:255',

            // Tipo de urgencia permitido.
            'tipo_urgencia' => 'required|in:Estándar,Urgente',
        ];
    }
}
