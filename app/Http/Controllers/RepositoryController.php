<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\RepositoryAccess;
use App\Models\RepositoryItem;
use Illuminate\Http\Request;

/**
 * TDR 5.2.8 Repositorio institucional: registro de enlaces, reporte de consultas, control de acceso por nivel.
 * TDR 5.17: medidas contra fuga de información -> los enlaces nunca se exponen en el listado; se accede
 * mediante redirección autenticada que valida el nivel y registra la consulta.
 */
class RepositoryController extends Controller
{
    private const LEVELS = ['publico' => 0, 'estudiante' => 1, 'docente' => 2, 'administrativo' => 3];

    public static function userLevel(): int
    {
        $u = auth()->user();
        if ($u->hasPermission('repositorio.gestionar') || $u->hasPermission('matricula.gestionar') || $u->hasPermission('admin.usuarios')) {
            return 3;
        }

        return $u->teacher ? 2 : 1;
    }

    private function allowedLevels(): array
    {
        $lvl = self::userLevel();

        return array_keys(array_filter(self::LEVELS, fn ($v) => $v <= $lvl));
    }

    public function index(Request $request)
    {
        $this->authorize('repositorio.consultar');
        $q = RepositoryItem::with('program')->whereIn('access_level', $this->allowedLevels())
            ->when($request->type, fn ($w, $t) => $w->where('type', $t))
            ->when($request->program, fn ($w, $p) => $w->where('program_id', $p));
        if ($s = trim((string) $request->q)) {
            $q->where(fn ($w) => $w->where('title', 'like', '%'.addcslashes($s, '%_').'%')->orWhere('authors', 'like', '%'.addcslashes($s, '%_').'%')->orWhere('keywords', 'like', '%'.addcslashes($s, '%_').'%'));
        }
        $report = null;
        if ($request->user()->hasPermission('repositorio.gestionar')) {
            $report = [
                'top' => RepositoryItem::withCount('accesses')->orderByDesc('accesses_count')->limit(10)->get(),
                'month' => RepositoryAccess::where('created_at', '>=', now()->startOfMonth())->count(),
                'users' => RepositoryAccess::where('created_at', '>=', now()->startOfMonth())->distinct()->count('user_id'),
            ];
        }

        return view('repository.index', ['items' => $q->orderBy('title')->paginate(24)->withQueryString(), 'programs' => Program::orderBy('name')->get(), 'report' => $report]);
    }

    public function open(Request $request, RepositoryItem $item)
    {
        $this->authorize('repositorio.consultar');
        abort_unless(in_array($item->access_level, $this->allowedLevels(), true), 403, 'Nivel de acceso insuficiente.');
        RepositoryAccess::create(['repository_item_id' => $item->id, 'user_id' => $request->user()->id, 'ip' => $request->ip()]);

        return redirect()->away($item->url);
    }
}
