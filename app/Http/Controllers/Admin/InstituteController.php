<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Alta y personalización de instituciones (solo superadmin de la plataforma).
 * Cada institución es un tenant independiente con marca propia (logo, colores, mensaje de
 * bienvenida) y un administrador maestro inicial con contraseña temporal de un solo uso.
 */
class InstituteController extends Controller
{
    private const LOGO_DIR = 'institutes';

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless($request->user()?->isSuperAdmin(), 403);

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $institutes = Institute::query()
            ->withCount('users')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('code', 'like', "%$s%")))
            ->orderBy('name')->get();

        return view('admin.institutes.index', compact('institutes'));
    }

    public function create()
    {
        return view('admin.institutes.form', ['inst' => new Institute(['active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $admin = $request->validate([
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|email:rfc|max:255|unique:users,email',
        ]);
        $plain = Str::password(14, symbols: false);

        $inst = DB::transaction(function () use ($request, $data, $admin, $plain) {
            $inst = Institute::create([...$this->attributes($data), 'settings' => [...Institute::DEFAULT_SETTINGS, 'brand' => $this->brand($data)]]);
            $this->storeLogo($request, $inst);

            $user = User::create([
                'institute_id' => $inst->id, 'name' => $admin['admin_name'], 'email' => strtolower($admin['admin_email']),
                'password' => Hash::make($plain), 'must_change_password' => true, 'active' => true,
            ]);
            $user->roles()->attach(Role::whereNull('institute_id')->where('slug', 'admin')->value('id'));

            return $inst;
        });

        return redirect()->route('institutes.index')->with('warn',
            "Institución «{$inst->name}» creada.\n"
            ."Administrador: ".strtolower($admin['admin_email'])." · Contraseña temporal: $plain (se pedirá cambiarla en el primer ingreso; no se volverá a mostrar).\n"
            ."Enlace de acceso: ".$inst->loginUrl());
    }

    public function edit(Institute $institute)
    {
        return view('admin.institutes.form', ['inst' => $institute]);
    }

    public function update(Request $request, Institute $institute)
    {
        $data = $this->validated($request, $institute);
        DB::transaction(function () use ($request, $data, $institute) {
            $institute->update([...$this->attributes($data), 'settings' => [...($institute->settings ?? []), 'brand' => $this->brand($data)]]);
            if ($request->boolean('remove_logo')) {
                $this->deleteLogo($institute);
            }
            $this->storeLogo($request, $institute);
        });

        return redirect()->route('institutes.index')->with('ok', "Institución «{$institute->name}» actualizada.");
    }

    public function toggle(Institute $institute)
    {
        $institute->update(['active' => ! $institute->active]);

        return back()->with('ok', "«{$institute->name}» ".($institute->active ? 'activada' : 'desactivada').'.');
    }

    /**
     * Borrado definitivo: solo si la institución no tiene información operativa (las FK restrict
     * lo impiden). Se exige escribir el código como confirmación. Si tiene datos, desactivarla.
     */
    public function destroy(Request $request, Institute $institute)
    {
        $request->validate(['confirm_code' => ['required', Rule::in([$institute->code])]],
            ['confirm_code.in' => 'El código de confirmación no coincide.']);

        try {
            DB::transaction(function () use ($institute) {
                $userIds = User::where('institute_id', $institute->id)->pluck('id');
                DB::table('role_user')->whereIn('user_id', $userIds)->delete();
                DB::table('personal_access_tokens')->where('tokenable_type', User::class)->whereIn('tokenable_id', $userIds)->delete();
                User::whereIn('id', $userIds)->delete();
                Role::where('institute_id', $institute->id)->get()->each(function (Role $r) {
                    $r->permissions()->detach();
                    $r->delete();
                });
                $institute->delete();
            });
        } catch (QueryException) {
            return back()->withErrors(['confirm_code' => "«{$institute->name}» ya tiene información registrada y no puede borrarse. Desactívela en su lugar."]);
        }
        $this->deleteLogo($institute, persist: false);
        if ((int) $request->session()->get('tenant_id') === $institute->id) {
            $request->session()->forget('tenant_id');
        }

        return redirect()->route('institutes.index')->with('ok', "Institución «{$institute->name}» eliminada.");
    }

    // ---------------------------------------------------------------------

    private function validated(Request $request, ?Institute $inst = null): array
    {
        $request->merge(['code' => strtoupper((string) $request->input('code'))]);

        return $request->validate([
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_-]{2,20}$/', Rule::unique('institutes', 'code')->ignore($inst?->id)],
            'name' => 'required|string|max:255',
            'modular_code' => 'nullable|string|max:20',
            'ruc' => 'nullable|digits:11',
            'province' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:255',
            'website' => 'nullable|url:https,http|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
            'active' => 'boolean',
            'brand_primary' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'brand_secondary' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'brand_welcome' => 'nullable|string|max:300',
            // Sin SVG (puede contener scripts). Solo mapas de bits, ≤ 1 MB.
            'logo' => 'nullable|file|max:1024|mimes:png,jpg,jpeg,webp|dimensions:max_width=2000,max_height=2000',
            'remove_logo' => 'boolean',
        ], ['code.regex' => 'El código solo admite letras, números, guion y guion bajo (2 a 20).']);
    }

    private function attributes(array $data): array
    {
        return [...collect($data)->only(['code', 'name', 'modular_code', 'ruc', 'province', 'district', 'address', 'website', 'email', 'phone'])->all(),
            'active' => (bool) ($data['active'] ?? false)];
    }

    private function brand(array $data): array
    {
        return ['primary' => strtolower($data['brand_primary']), 'secondary' => strtolower($data['brand_secondary']), 'welcome' => $data['brand_welcome'] ?? null];
    }

    private function storeLogo(Request $request, Institute $inst): void
    {
        if (! $request->hasFile('logo')) {
            return;
        }
        $this->deleteLogo($inst, persist: false);
        $path = $request->file('logo')->storeAs(self::LOGO_DIR.'/'.$inst->id, 'logo-'.Str::random(12).'.'.$request->file('logo')->extension(), 'public');
        $inst->update(['logo_path' => $path]);
    }

    private function deleteLogo(Institute $inst, bool $persist = true): void
    {
        if ($inst->logo_path) {
            Storage::disk('public')->delete($inst->logo_path);
            if ($persist) {
                $inst->update(['logo_path' => null]);
            }
        }
    }
}
