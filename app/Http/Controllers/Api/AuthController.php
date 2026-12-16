<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LoginEvent;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** TDR 5.3.1: inicio de sesión de la app móvil (token Sanctum, revocable). */
class AuthController extends Controller
{
    public function login(Request $request)
    {
        $cred = $request->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:255', 'device_name' => 'required|string|max:100']);
        $user = User::where('email', strtolower($cred['email']))->first();
        if ($user?->isLocked()) {
            return response()->json(['message' => 'Cuenta bloqueada temporalmente.'], 423);
        }
        if (! $user || ! $user->active || ! Hash::check($cred['password'], $user->password)) {
            event(new Failed('sanctum', $user, ['email' => $cred['email']]));

            return response()->json(['message' => 'Credenciales incorrectas.'], 422);
        }
        app(\App\Support\Tenant::class)->set($user->institute_id); // petición sin sesión: fijar tenant tras autenticar
        if (! $user->student) {
            return response()->json(['message' => 'La app móvil está disponible para estudiantes.'], 403);
        }
        $user->forceFill(['failed_logins' => 0, 'locked_until' => null, 'last_login_at' => now(), 'last_login_ip' => $request->ip()])->saveQuietly();
        LoginEvent::create(['user_id' => $user->id, 'institute_id' => $user->institute_id, 'email' => $user->email, 'event' => 'login', 'channel' => 'api',
            'ip' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 255), 'logged_in_at' => now(), 'last_activity_at' => now()]);
        $token = $user->createToken(substr($cred['device_name'], 0, 100), ['student'], now()->addDays(30))->plainTextToken;

        return response()->json(['token' => $token, 'must_change_password' => $user->must_change_password, 'user' => $this->profile($user)]);
    }

    public function me(Request $request)
    {
        return response()->json($this->profile($request->user()));
    }

    /** Cambio de contraseña (obligatorio en el primer acceso: la clave inicial es el DNI). Revoca los demás tokens. */
    public function changePassword(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::defaults(), 'different:current_password'],
        ]);
        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json(['message' => 'La contraseña actual no es correcta.', 'errors' => ['current_password' => ['La contraseña actual no es correcta.']]], 422);
        }
        $user->forceFill(['password' => Hash::make($data['password']), 'must_change_password' => false])->save();
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return response()->json(['message' => 'Contraseña actualizada.', 'must_change_password' => false]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        LoginEvent::create(['user_id' => $request->user()->id, 'institute_id' => $request->user()->institute_id, 'email' => $request->user()->email,
            'event' => 'logout', 'channel' => 'api', 'ip' => $request->ip(), 'logged_out_at' => now()]);

        return response()->noContent();
    }

    private function profile(User $u): array
    {
        $s = $u->student()->with('program')->first();

        return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'institute' => $u->institute?->name,
            'student' => $s ? ['code' => $s->code, 'dni' => $s->dni, 'program' => $s->program->name, 'status' => $s->status] : null];
    }
}
