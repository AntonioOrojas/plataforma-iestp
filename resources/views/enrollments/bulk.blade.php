@extends('layouts.app')
@section('title', 'Matrícula en bloque')
@section('content')
<div class="card"><div class="card-body">
<p><b>{{ $group->program->name }}</b> · Periodo {{ $group->period->code }} · {{ \App\Services\RegistraService::romanOf($group->semester) }}-{{ $group->section }} ({{ $group->shift }}) · Capacidad {{ $group->capacity }}</p>
<form method="post" action="{{ route('enrollments.bulk.store', $group) }}">@csrf
<div class="table-responsive" style="max-height:60vh"><table class="table table-sm"><thead><tr><th><input type="checkbox" class="form-check-input" data-check-all=".chk-st" aria-label="Todos"></th><th>Código</th><th>DNI</th><th>Estudiante</th><th>Ingreso</th></tr></thead><tbody>
@forelse($candidates as $s)<tr><td><input type="checkbox" class="form-check-input chk-st" name="students[]" value="{{ $s->id }}"></td><td>{{ $s->code }}</td><td>{{ $s->dni }}</td><td>{{ $s->full_name }}</td><td>{{ $s->admission_period }}</td></tr>
@empty<tr><td colspan="5" class="text-muted text-center">No hay estudiantes activos del programa pendientes de matrícula.</td></tr>@endforelse</tbody></table></div>
<div class="d-flex gap-2 mt-2"><select name="type" class="form-select form-select-sm w-auto"><option value="regular">Regular</option><option value="extemporanea">Extemporánea</option></select>
<button class="btn btn-primary btn-sm">Matricular seleccionados (enrola todas las UD del grupo)</button></div></form></div></div>
@endsection
