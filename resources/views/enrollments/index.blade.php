@extends('layouts.app')
@section('title', 'Matrículas')
@section('content')
<div class="row g-3">
<div class="col-lg-4">
  <div class="card mb-3"><div class="card-header bg-white fw-semibold">Matrícula individual</div><div class="card-body">
  <form method="post" action="{{ route('enrollments.store') }}">@csrf
    <div class="mb-2"><label class="form-label small">Código o DNI del estudiante</label><input name="student_code" value="{{ old('student_code') }}" class="form-control form-control-sm" required></div>
    <div class="mb-2"><label class="form-label small">Grupo</label><select name="enrollment_group_id" class="form-select form-select-sm" required>
      @foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->program->code }} · {{ \App\Services\RegistraService::romanOf($g->semester) }}-{{ $g->section }} ({{ $g->enrollments_count }}/{{ $g->capacity }})</option>@endforeach</select></div>
    <div class="mb-2"><label class="form-label small">Tipo</label><select name="type" class="form-select form-select-sm"><option value="regular">Regular</option><option value="extemporanea">Extemporánea</option><option value="rezagado">Rezagado</option></select></div>
    <button class="btn btn-sm btn-primary w-100">Matricular</button></form></div></div>
  <div class="card"><div class="card-header bg-white fw-semibold">Grupos de matrícula · matrícula en bloque</div><ul class="list-group list-group-flush small">
  @forelse($groups as $g)<li class="list-group-item d-flex justify-content-between align-items-center">
    <a href="{{ route('enrollments.index', ['period'=>$periodId,'group'=>$g->id]) }}">{{ $g->program->name }} · {{ \App\Services\RegistraService::romanOf($g->semester) }}-{{ $g->section }}</a>
    <span><span class="badge text-bg-light">{{ $g->enrollments_count }}/{{ $g->capacity }}</span> <a class="btn btn-sm btn-outline-primary py-0" href="{{ route('enrollments.bulk', $g) }}">Bloque</a></span></li>
  @empty<li class="list-group-item text-muted">Sin grupos en el periodo. Cree grupos en Académico › Grupos.</li>@endforelse</ul></div>
</div>
<div class="col-lg-8"><div class="card"><div class="card-body">
<form class="row g-2 mb-3"><div class="col-md-3"><select name="period" class="form-select form-select-sm" data-autosubmit>@foreach($periods as $p)<option value="{{ $p->id }}" @selected($p->id==$periodId)>{{ $p->code }} ({{ $p->status }})</option>@endforeach</select></div>
<div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Código, DNI o apellido"></div>
<div class="col text-end">@can('matricula.reportes')<a class="btn btn-sm btn-outline-secondary" href="{{ route('enrollments.report', ['period'=>$periodId]) }}"><i class="bi bi-bar-chart"></i> Reportes</a>@endcan</div></form>
<div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Código</th><th>Estudiante</th><th>Programa</th><th>Grupo</th><th>Tipo</th><th>Estado</th><th></th></tr></thead><tbody>
@forelse($rows as $e)<tr><td>{{ $e->student->code }}</td><td>{{ $e->student->full_name }}</td><td class="small">{{ $e->student->program->name }}</td><td>{{ \App\Services\RegistraService::romanOf($e->semester) }}-{{ $e->group?->section }}</td><td>{{ $e->type }}</td>
<td><span class="badge text-bg-{{ $e->status==='matriculado'?'success':'secondary' }}">{{ $e->status }}</span></td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('enrollments.show', $e) }}">Ver</a> <a class="btn btn-sm btn-outline-secondary" href="{{ route('enrollments.ficha', $e) }}" target="_blank"><i class="bi bi-printer"></i></a></td></tr>
@empty<tr><td colspan="7" class="text-center text-muted">Sin matrículas.</td></tr>@endforelse</tbody></table></div>{{ $rows->links() }}</div></div></div>
</div>
@endsection
