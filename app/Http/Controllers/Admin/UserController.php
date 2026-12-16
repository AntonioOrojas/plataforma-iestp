<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** TDR 5.17: altas, bajas y modificaciones de derechos de acceso y credenciales. */
class UserController extends Controller
{
    public function __construct(private Tenant $tenant)
    {
        $this->middleware('can:admin.usuarios');
    }

    /** Usuarios del IESTP activo (User no usa global scope: filtrado explícito). */
    private function scoped()
    {
        return User::query()->where('institute_id', $this->tenant->id());
    }

    /** Roles asignables: plantillas de sistema + roles propios del IESTP. Solo superadmin asigna roles multi-IESTP. */
    private function assignableRoles()
    {
        return Role::query()->where(fn ($q) => $q->whereNull('institute_id')->orWhere('institute_id', $this->tenant->id()))
            ->when(! auth()->user()->isSuperAdmin(), fn ($q) => $q->whereNotIn('slug', [User::SUPERADMIN, User::SUPERVISOR]))
            ->orderBy('name')->get();
    }

    public function index(Request $request)
    {
        $users = $this->scoped()->with('roles')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('dni', $s)))
            ->when($request->role, fn ($q, $r) => $q->whereHas('roles', fn ($x) => $x->where('roles.id', $r)))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'roles' => $this->assignableRoles()]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['active' => true]), 'roles' => $this->assignableRoles()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $plain = $data['password'] ?? Str::password(12, symbols: false);
        DB::transaction(function () use ($data, $plain) {
            $user = User::create([...collect($data)->except(['roles', 'password'])->all(),
                'institute_id' => $this->tenant->id(), 'password' => Hash::make($plain), 'must_change_password' => true]);
            $user->roles()->sync($data['roles']);
        });

        return redirect()->route('users.index')->with('warn', "Usuario creado. Contraseña temporal: $plain (cámbiela en el primer ingreso; no se volverá a mostrar).");
    }

    public function edit(int $id)
    {
        return view('admin.users.form', ['user' => $this->scoped()->findOrFail($id), 'roles' => $this->assignableRoles()]);
    }

    public function update(Request $request, int $id)
    {
        $user = $this->scoped()->findOrFail($id);
        $data = $this->validated($request, $user);
        if ($user->id === $request->user()->id && ! $data['active']) {
            return back()->withErrors(['active' => 'No puede desactivar su propia cuenta.']);
        }
        DB::transaction(function () use ($user, $data) {
            $user->update(collect($data)->except(['roles', 'password'])->all());
            $before = $user->roles->pluck('id')->sort()->values()->all();
            $user->roles()->sync($data['roles']);
            if ($before !== collect($data['roles'])->map(fn ($r) => (int) $r)->sort()->values()->all()) {
                \App\Models\AuditLog::create(['institute_id' => $user->institute_id, 'user_id' => auth()->id(), 'action' => 'roles_changed',
                    'auditable_type' => User::class, 'auditable_id' => $user->id, 'old_values' => ['roles' => $before], 'new_values' => ['roles' => $data['roles']], 'ip' => request()->ip()]);
            }
            if (! $user->active) {
                $user->tokens()->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete(); // baja inmediata
            }
        });

        return redirect()->route('users.index')->with('ok', 'Usuario actualizado.');
    }

    public function resetPassword(int $id)
    {
        $user = $this->scoped()->findOrFail($id);
        $plain = Str::password(12, symbols: false);
        $user->forceFill(['password' => Hash::make($plain), 'must_change_password' => true, 'failed_logins' => 0, 'locked_until' => null])->save();
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        return back()->with('warn', "Contraseña restablecida para {$user->email}. Temporal: $plain");
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $allowedRoles = $this->assignableRoles()->pluck('id')->all();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'dni' => ['nullable', 'digits_between:8,12'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::in($allowedRoles)], // evita escalada de privilegios
        ]);
        $data['email'] = strtolower($data['email']);
        $data['active'] = $request->boolean('active');

        return $data;
    }
}
