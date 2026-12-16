<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** TDR 5.1.5: permitir la creación de más roles; escalado de privilegios por rol. */
class RoleController extends Controller
{
    public function __construct(private Tenant $tenant)
    {
        $this->middleware('can:admin.roles');
    }

    public function index()
    {
        $roles = Role::with('permissions')->withCount('users')
            ->where(fn ($q) => $q->whereNull('institute_id')->orWhere('institute_id', $this->tenant->id()))->orderBy('is_system', 'desc')->orderBy('name')->get();

        return view('admin.roles.index', compact('roles'));
    }

    public function create()
    {
        return view('admin.roles.form', ['role' => new Role, 'permissions' => $this->grantable()->groupBy('module')]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $role = Role::create(['institute_id' => $this->tenant->id(), 'name' => $data['name'], 'description' => $data['description'] ?? null,
            'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4))]);
        $role->permissions()->sync($data['permissions']);

        return redirect()->route('roles.index')->with('ok', 'Rol creado.');
    }

    public function edit(int $id)
    {
        $role = $this->editable($id);

        return view('admin.roles.form', ['role' => $role, 'permissions' => $this->grantable()->groupBy('module')]);
    }

    public function update(Request $request, int $id)
    {
        $role = $this->editable($id);
        $data = $this->validated($request);
        $role->update(['name' => $data['name'], 'description' => $data['description'] ?? null]);
        $role->permissions()->sync($data['permissions']);

        return redirect()->route('roles.index')->with('ok', 'Rol actualizado.');
    }

    public function destroy(int $id)
    {
        $role = $this->editable($id);
        if ($role->users()->exists()) {
            return back()->withErrors(['role' => 'El rol tiene usuarios asignados.']);
        }
        $role->delete();

        return back()->with('ok', 'Rol eliminado.');
    }

    /** Los roles de sistema solo los edita el superadmin; un admin IESTP solo edita roles propios. */
    private function editable(int $id): Role
    {
        $role = Role::findOrFail($id);
        $ok = auth()->user()->isSuperAdmin() ? ($role->slug !== 'superadmin') : ($role->institute_id === $this->tenant->id() && ! $role->is_system);
        abort_unless($ok, 403, 'Rol no editable.');

        return $role;
    }

    /** Un administrador no puede otorgar permisos que él mismo no posee (anti escalada). */
    private function grantable()
    {
        $u = auth()->user();

        return Permission::orderBy('module')->orderBy('slug')->get()
            ->filter(fn ($p) => $u->isSuperAdmin() || ($u->hasPermission($p->slug) && ! in_array($p->slug, ['admin.instituciones', 'supervisor.dashboard'], true)));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['integer', \Illuminate\Validation\Rule::in($this->grantable()->pluck('id')->all())],
        ]);
    }
}
