<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoginEvent;
use App\Support\Tenant;
use Illuminate\Http\Request;

/** TDR 5.17: control de accesos (ingresos), tiempo de actividad y registro de acciones. */
class AuditController extends Controller
{
    public function __construct(private Tenant $tenant)
    {
        $this->middleware('can:admin.auditoria');
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'accesos');
        $from = $request->date('from') ?? today()->subDays(7);
        $to = ($request->date('to') ?? today())->endOfDay();
        if ($tab === 'acciones') {
            $rows = AuditLog::with('user')->where('institute_id', $this->tenant->id())->whereBetween('created_at', [$from, $to])
                ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('auditable_type', 'like', "%$s%")->orWhere('action', $s)))
                ->orderByDesc('id')->paginate(50)->withQueryString();
        } else {
            $rows = LoginEvent::with('user')->where('institute_id', $this->tenant->id())->whereBetween('created_at', [$from, $to])
                ->when($request->q, fn ($q, $s) => $q->where('email', 'like', "%$s%"))
                ->orderByDesc('id')->paginate(50)->withQueryString();
        }

        return view('admin.audit', compact('rows', 'tab', 'from', 'to'));
    }
}
