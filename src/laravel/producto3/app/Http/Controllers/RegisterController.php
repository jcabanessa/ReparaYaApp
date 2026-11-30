
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class RegisterController extends Controller
{
    // Mostrar el formulario de registro.
    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    // Procesar el registro de un nuevo usuario.
    public function register(Request $request)
    {
        // Validar los datos del formulario.
        $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        // Crear el usuario como particular.
        $user = User::create([
            'nombre' => $request->nombre,
            'email' => $request->email,
            'password' => $request->password,
            'rol' => 'particular',
        ]);

        // Iniciar sesión automáticamente.
        Auth::login($user);

        // Redirigir al área del cliente.
        return redirect()->route('cliente.dashboard');
    }
}
