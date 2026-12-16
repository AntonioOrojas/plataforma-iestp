<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /** TDR 5.1.8: /acceso/{codigo} es el enlace que cada IESTP publica en su página web. */
    public function show(?string $code = null)
    {
        $institute = $code ? \App\Models\Institute::where('code', strtoupper($code))->where('active', true)->firstOrFail() : null;

        return view('auth.login', ['institute' => $institute]);
    }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string', 'max:255']]);
        $user = User::where('email', strtolower($cred['email']))->first();

        if ($user?->isLocked()) {
            throw ValidationException::withMessages(['email' => 'Cuenta bloqueada temporalmente por intentos fallidos. Intente después de '.$user->locked_until->format('H:i').'.']);
        }
        // Mensaje genérico: no revela si el correo existe (enumeración de usuarios)
        if (! $user || ! $user->active || ! Auth::attempt(['email' => $user->email, 'password' => $cred['password'], 'active' => true], false)) {
            if ($user && $user->active === false) {
                event(new Failed('web', $user, $cred));
            }
            throw ValidationException::withMessages(['email' => 'Credenciales incorrectas.']);
        }
        $request->session()->regenerate(); // previene session fixation

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showChangePassword()
    {
        return view('auth.change-password');
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults(), 'different:current_password'],
        ]);
        $user = $request->user();
        $user->forceFill(['password' => Hash::make($data['password']), 'must_change_password' => false])->save();
        Auth::logoutOtherDevices($data['password']);
        $user->tokens()->delete(); // revoca tokens móviles previos
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('ok', 'Contraseña actualizada.');
    }
}
