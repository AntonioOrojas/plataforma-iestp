<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\Admission;
use App\Models\CalendarEvent;
use App\Models\Complaint;
use App\Models\Debt;
use App\Models\Enrollment;
use App\Models\PaymentDocument;
use App\Models\ProcedureRequest;
use App\Models\Student;
use App\Models\SupportTicket;
use App\Models\Teacher;
use App\Support\Tenant;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        // Plataforma recién instalada: el superadmin empieza registrando instituciones.
        if ($u->isSuperAdmin() && ! \App\Models\Institute::query()->exists()) {
            return redirect()->route('institutes.index');
        }
        if ($u->student && $u->hasPermission('estudiante.portal') && ! $u->hasPermission('matricula.gestionar')) {
            return redirect()->route('portal.index');
        }
        if ($u->teacher && $u->hasPermission('docente.portal') && ! $u->hasPermission('matricula.gestionar')) {
            return redirect()->route('teacher.index');
        }
        $period = AcademicPeriod::where('status', 'abierto')->orderByDesc('starts_on')->first();
        $stats = [
            'Estudiantes activos' => Student::where('status', 'activo')->count(),
            'Docentes activos' => Teacher::where('active', true)->count(),
            'Matriculados '.($period?->code ?? '') => $period ? Enrollment::where('academic_period_id', $period->id)->where('status', 'matriculado')->count() : 0,
            'Postulantes '.($period?->code ?? '') => $period ? Admission::where('academic_period_id', $period->id)->count() : 0,
        ];
        if ($u->hasPermission('tesoreria.reportes')) {
            $stats['Recaudado hoy (S/)'] = number_format((float) PaymentDocument::where('status', 'emitido')->whereDate('issued_on', today())->sum('total'), 2);
            $stats['Deuda pendiente (S/)'] = number_format((float) Debt::whereIn('status', ['pendiente', 'parcial'])->sum('balance'), 2);
        }
        $pending = [
            'Trámites pendientes' => $u->hasPermission('mesa.gestionar') ? ProcedureRequest::whereNotIn('status', ['atendido', 'archivado'])->count() : null,
            'Denuncias abiertas' => $u->hasPermission('seguimiento.denuncias') ? Complaint::whereNotIn('status', ['resuelta', 'archivada'])->count() : null,
            'Tickets de soporte abiertos' => $u->hasPermission('soporte.atender') ? SupportTicket::whereIn('status', ['abierto', 'en_atencion'])->count() : null,
        ];
        $events = CalendarEvent::where('starts_on', '>=', today()->subDays(1))->orderBy('starts_on')->limit(6)->get();

        return view('dashboard', compact('stats', 'pending', 'events', 'period'));
    }

    public function switchTenant(Request $request)
    {
        abort_unless($request->user()->isCrossTenant(), 403);
        $id = $request->validate(['institute_id' => 'required|integer|exists:institutes,id'])['institute_id'];
        $request->session()->put('tenant_id', (int) $id);

        return redirect()->route('dashboard');
    }

    public function calendar()
    {
        $events = CalendarEvent::with('period')->orderBy('starts_on')->where('starts_on', '>=', today()->subMonths(2))->get();

        return view('calendar', compact('events'));
    }
}
