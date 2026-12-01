<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // Utiliza la tabla users, que con el prefijo de la base de datos
    // corresponde a laravel_users.
    protected $table = 'usuarios';

    // Campos que pueden asignarse masivamente.
    protected $fillable = [
        'name',
        'nombre',
        'email',
        'password',
        'rol', // 'admin', 'tecnico', 'particular','gestora'
        'telefono',
    ];

    // Campos ocultos en las respuestas.
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Conversión automática de atributos.
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    // Comprobar si el usuario es administrador.
    public function isAdmin()
    {
        return $this->rol === 'admin';
    }

    // Comprobar si el usuario es técnico.
    public function isTecnico()
    {
        return $this->rol === 'tecnico';
    }

    // Comprobar si el usuario es particular.
    public function isParticular()
    {
        return $this->rol === 'particular';
    }

    public function isGestora()
    {
        return $this->rol === 'gestora';
    }

    public function perfilTecnico()
    {
        return $this->hasOne(Tecnico::class, 'usuario_id');
    }
}
