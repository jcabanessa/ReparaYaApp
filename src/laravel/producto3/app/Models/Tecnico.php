<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Representa el perfil profesional de un técnico.
 *
 * Cada técnico está vinculado a una cuenta de usuario
 * y a una especialidad de servicio.
 */
class Tecnico extends Model
{
    /**
     * Nombre de la tabla asociada al modelo.
     */
    protected $table = 'tecnicos';

    /**
     * La tabla no utiliza created_at ni updated_at.
     */
    public $timestamps = false;

    /**
     * Campos que pueden asignarse mediante asignación masiva.
     */
    protected $fillable = [
        'usuario_id',
        'nombre_completo',
        'especialidad_id',
        'disponible',
    ];

    /**
     * Obtiene el usuario asociado al perfil del técnico.
     */
    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /**
     * Obtiene la especialidad asignada al técnico.
     */
    public function especialidad()
    {
        return $this->belongsTo(Especialidad::class, 'especialidad_id');
    }
}
