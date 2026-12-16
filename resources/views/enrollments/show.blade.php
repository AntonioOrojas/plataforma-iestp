@extends('layouts.app')
@section('title', 'Matrícula '.$e->period->code.' · '.$e->student->full_name)
@section('content')
<div class="card mb-3"><div class="card-body d-flex flex-wrap gap-4">
<div><div class="small text-muted">Estudiante</div><a href="{{ route('students.show', $e->student) }}">{{ $e->student->code }} · {{ $e->student->full_name }}</a></div>
<div><div class="small text-muted">Programa</div>{{ $e->student->program->name }}</div>
<div><div class="small text-muted">Grupo</div>{{ \App\Services\RegistraService::romanOf($e->semester) }}-{{ $e->group?->section }}</div>
<div><div class="small text-muted">Estado</div>{{ $e->status }}</div>
<div class="ms-auto"><a class="btn btn-sm btn-outline-secondary" href="{{ route('enrollments.ficha', $e) }}" target="_blank"><i class="bi bi-printer"></i> Ficha de matrícula</a></div></div></div>
<div class="card mb-3"><div class="card-header bg-white fw-semibold">Unidades didácticas enroladas</div><div class="table-responsive"><table class="table table-sm align-middle mb-0">
<thead><tr><th>Código</th><th>Unidad didáctica</th><th>Grupo</th><th>Créd.</th><th>Docente</th><th>Nota</th><th>Estado</th><th>Retiro</th></tr></thead><tbody>
@foreach($e->units as $u)<tr><td>{{ $u->courseSection->unit->code }}</td><td>{{ $u->courseSection->unit->name }}</td><td>{{ $u->courseSection->group->section }}</td><td>{{ $u->courseSection->unit->credits }}</td><td class="small">{{ $u->courseSection->teacher?->full_name }}</td><td>{{ $u->final_grade !== null ? (int)$u->final_grade : '' }}</td>
<td>{{ $u->status }} @if($u->withdrawal_type)<span class="small text-muted">({{ $u->withdrawal_type }}: {{ $u->withdrawal_reason }})</span>@endif</td>
<td>@if($u->status==='matriculado' && !$u->courseSection->grades_closed)<form method="post" action="{{ route('enrollments.withdraw-unit', $u) }}" class="d-flex gap-1" data-confirm="¿Registrar retiro de la UD?">@csrf
<select name="type" class="form-select form-select-sm"><option value="parcial">Parcial</option><option value="reglamento">Por reglamento</option></select><input name="reason" class="form-control form-control-sm" placeholder="Motivo" required><button class="btn btn-sm btn-outline-danger">Retirar</button></form>@endif</td></tr>@endforeach
</tbody></table></div></div>
@if($e->status==='matriculado')
<div class="row g-3"><div class="col-md-6"><div class="card card-body"><form method="post" action="{{ route('enrollments.add-unit', $e) }}" class="d-flex gap-2">@csrf
<select name="course_section_id" class="form-select form-select-sm" required><option value="">Agregar UD (enrolamiento por estudiante)…</option>@foreach($available as $cs)<option value="{{ $cs->id }}">{{ $cs->unit->code }} {{ $cs->unit->name }} · {{ \App\Services\RegistraService::romanOf($cs->group->semester) }}-{{ $cs->group->section }}</option>@endforeach</select>
<button class="btn btn-sm btn-primary">Agregar</button></form></div></div>
<div class="col-md-6"><div class="card card-body"><form method="post" action="{{ route('enrollments.withdraw-total', $e) }}" class="d-flex gap-2" data-confirm="¿Retiro TOTAL de la matrícula?">@csrf
<input name="reason" class="form-control form-control-sm" placeholder="Motivo del retiro total" required><button class="btn btn-sm btn-danger">Retiro total</button></form></div></div></div>
@endif
@endsection
