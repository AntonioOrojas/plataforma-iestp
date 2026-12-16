<?php

namespace App\Http\Controllers;

use App\Models\Institute;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;

/** TDR 5.5: usuario supervisor para el especialista del PP 147 (vista consolidada de los 8 IESTP, solo lectura). */
class SupervisorController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:supervisor.dashboard');
    }

    public function index()
    {
        $count = fn (string $table, ?callable $f = null) => DB::table($table)->when($f, $f)->selectRaw('institute_id, COUNT(*) n')->groupBy('institute_id')->pluck('n', 'institute_id');
        $data = [
            'students' => $count('students', fn ($q) => $q->where('status', 'activo')),
            'teachers' => $count('teachers', fn ($q) => $q->where('active', true)),
            'enrollments' => DB::table('enrollments')->join('academic_periods', 'academic_periods.id', '=', 'enrollments.academic_period_id')
                ->where('academic_periods.status', 'abierto')->where('enrollments.status', 'matriculado')
                ->selectRaw('enrollments.institute_id, COUNT(*) n')->groupBy('enrollments.institute_id')->pluck('n', 'institute_id'),
            'resources' => $count('vc_resources'),
            'activities' => $count('vc_activities'),
            'repository' => $count('repository_items'),
            'logins30' => DB::table('login_events')->where('event', 'login')->where('created_at', '>=', now()->subDays(30))
                ->selectRaw('institute_id, COUNT(DISTINCT user_id) n')->groupBy('institute_id')->pluck('n', 'institute_id'),
            'tickets' => $count('support_tickets', fn ($q) => $q->whereIn('status', ['abierto', 'en_atencion'])),
        ];

        return view('supervisor.index', ['institutes' => Institute::orderBy('name')->get(), 'd' => $data]);
    }
}
