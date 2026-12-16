<?php

namespace App\Http\Controllers;

use App\Crud\Registry;
use App\Models\Concerns\BelongsToInstitute;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/** CRUD genérico para catálogos (definidos en App\Crud\Registry). */
class CrudController extends Controller
{
    public function __construct(private Tenant $tenant) {}

    private function def(string $resource): array
    {
        $def = Registry::get($resource);
        abort_unless(auth()->user()->hasPermission($def['perm']), 403);

        return $def;
    }

    private function find(array $def, $id): Model
    {
        return $def['model']::query()->findOrFail($id); // global scope => 404 si es de otro IESTP
    }

    public function index(Request $request, string $resource)
    {
        $def = $this->def($resource);
        $q = $def['model']::query()->with($def['with'] ?? [])->withCount($def['withCount'] ?? []);
        if ($s = trim((string) $request->query('q'))) {
            $q->where(function ($w) use ($def, $s) {
                foreach ($def['search'] ?? [] as $col) {
                    $w->orWhere($col, 'like', '%'.addcslashes($s, '%_\\').'%');
                }
            });
        }
        foreach ($def['filters'] ?? [] as $f) {
            if ($request->filled($f)) {
                $q->where($f, $request->query($f));
            }
        }
        foreach ($def['order'] ?? ['id'] as $o) {
            $q->orderBy($o, $o === 'id' ? 'desc' : 'asc');
        }

        return view('crud.index', ['def' => $def, 'rows' => $q->paginate(25)->withQueryString(), 'filterOptions' => $this->filterOptions($def)]);
    }

    public function create(string $resource)
    {
        $def = $this->def($resource);

        return view('crud.form', ['def' => $def, 'item' => new $def['model'], 'options' => $this->options($def)]);
    }

    public function store(Request $request, string $resource)
    {
        $def = $this->def($resource);
        $item = new $def['model'];
        $this->save($request, $def, $item);

        return redirect()->route('crud.index', $resource)->with('ok', ucfirst($def['singular']).' registrado correctamente.');
    }

    public function edit(string $resource, int $id)
    {
        $def = $this->def($resource);

        return view('crud.form', ['def' => $def, 'item' => $this->find($def, $id), 'options' => $this->options($def)]);
    }

    public function update(Request $request, string $resource, int $id)
    {
        $def = $this->def($resource);
        $this->save($request, $def, $this->find($def, $id));

        return redirect()->route('crud.index', $resource)->with('ok', ucfirst($def['singular']).' actualizado.');
    }

    public function destroy(string $resource, int $id)
    {
        $def = $this->def($resource);
        try {
            $this->find($def, $id)->delete();
        } catch (QueryException $e) {
            return back()->withErrors(['delete' => 'No se puede eliminar: el registro tiene información relacionada. Puede desactivarlo.']);
        }

        return back()->with('ok', ucfirst($def['singular']).' eliminado.');
    }

    private function save(Request $request, array $def, Model $item): void
    {
        $rules = [];
        $scoped = in_array(BelongsToInstitute::class, class_uses_recursive($def['model']), true);
        $table = $item->getTable();
        foreach ($def['fields'] as $name => $f) {
            [$label, $type, $r] = $f;
            $extra = $f[3] ?? [];
            $rr = explode('|', $r);
            if ($type === 'model') {
                $m = new $extra['model'];
                $exists = Rule::exists($m->getTable(), 'id');
                if (in_array(BelongsToInstitute::class, class_uses_recursive($extra['model']), true)) {
                    $exists->where('institute_id', $this->tenant->id()); // impide referenciar datos de otro IESTP
                }
                $rr[] = $exists;
            }
            if (! empty($extra['unique'])) {
                $u = Rule::unique($table, $name)->ignore($item->getKey());
                $rr[] = $scoped ? $u->where('institute_id', $this->tenant->id()) : $u;
            }
            if (! empty($extra['unique_global'])) {
                $rr[] = Rule::unique($table, $name)->ignore($item->getKey());
            }
            if (! empty($extra['unique_users_via'])) {
                $rr[] = Rule::unique('users', 'email')->ignore($item->{$extra['unique_users_via']});
            }
            $rules[$name] = $rr;
        }
        $labels = collect($def['fields'])->map(fn ($f) => $f[0])->all();
        $data = $request->validate($rules, [], $labels);
        foreach ($def['fields'] as $name => $f) {
            if ($f[1] === 'checkbox') {
                $data[$name] = $request->boolean($name);
            }
        }
        $item->fill(Arr::only($data, array_keys($def['fields'])));
        if (isset($def['before_save'])) {
            call_user_func($def['before_save'], $item);
        }
        $item->save();
        if (isset($def['after_save'])) {
            call_user_func($def['after_save'], $item->fresh());
        }
    }

    private function options(array $def): array
    {
        $out = [];
        foreach ($def['fields'] as $name => $f) {
            $extra = $f[3] ?? [];
            if ($f[1] === 'select') {
                $out[$name] = $extra['options'];
            } elseif ($f[1] === 'model') {
                $label = $extra['label'];
                $out[$name] = $extra['model']::query()->limit(2000)->get()
                    ->mapWithKeys(fn ($m) => [$m->id => is_callable($label) ? $label($m) : $m->{$label}])->sort()->all();
            }
        }

        return $out;
    }

    private function filterOptions(array $def): array
    {
        $opts = $this->options(['fields' => Arr::only($def['fields'], $def['filters'] ?? [])]);
        if (in_array('teacher_id', $def['filters'] ?? [], true) && ! isset($opts['teacher_id'])) {
            $opts['teacher_id'] = \App\Models\Teacher::all()->pluck('full_name', 'id')->all();
        }
        if (in_array('academic_period_id', $def['filters'] ?? [], true) && ! isset($opts['academic_period_id'])) {
            $opts['academic_period_id'] = \App\Models\AcademicPeriod::orderByDesc('code')->pluck('code', 'id')->all();
        }

        return $opts;
    }
}
