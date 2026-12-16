@extends('layouts.app')
@section('title', $section->unit->name)
@section('content')
<div class="card mb-3"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
<div>{{ $section->group->program->name }} · {{ \App\Services\RegistraService::romanOf($section->group->semester) }}-{{ $section->group->section }} · Periodo {{ $section->period->code }} · {{ $section->unit->credits }} créditos</div>
<div class="ms-auto d-flex flex-wrap gap-2">
<a class="btn btn-sm btn-primary" href="{{ route('teacher.attendance', $section) }}"><i class="bi bi-check2-square"></i> Registrar asistencia</a>
<a class="btn btn-sm btn-primary" href="{{ route('teacher.grades', $section) }}"><i class="bi bi-123"></i> Registrar evaluaciones</a>
<a class="btn btn-sm btn-outline-primary" href="{{ route('aula.course', $section) }}"><i class="bi bi-laptop"></i> Aula virtual</a>
<a class="btn btn-sm btn-outline-secondary" href="{{ route('teacher.absence-risk', $section) }}">Riesgo inasistencia</a>
<a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.acta-aux', $section) }}" target="_blank">Acta auxiliar</a>
@if($section->grades_closed)<a class="btn btn-sm btn-outline-success" href="{{ route('reports.acta', $section) }}" target="_blank">Acta oficial</a>@endif
</div></div></div>
<div class="row g-3">
<div class="col-lg-8"><div class="card"><div class="card-header bg-white fw-semibold">Listado de estudiantes</div><div class="table-responsive"><table class="table table-sm mb-0">
<thead><tr><th>#</th><th>Código</th><th>Estudiante</th><th>Correo</th><th>Estado</th><th>Promedio</th></tr></thead><tbody>
@foreach($students as $i => $eu)<tr @class(['text-muted'=>$eu->status!=='matriculado'])><td>{{ $loop->iteration }}</td><td>{{ $eu->enrollment->student->code }}</td><td>{{ $eu->enrollment->student->full_name }}</td><td class="small">{{ $eu->enrollment->student->email }}</td><td>{{ $eu->status }}</td>
<td @class(['grade-ok'=>$eu->approved===true,'grade-fail'=>$eu->approved===false])>{{ $eu->final_grade !== null ? (int)$eu->final_grade : '' }}</td></tr>@endforeach</tbody></table></div></div></div>
<div class="col-lg-4">
<div class="card mb-3"><div class="card-header bg-white fw-semibold">Avance curricular (sílabo)</div><div class="card-body"><form method="post" action="{{ route('teacher.progress', $section) }}" class="d-flex gap-2">@csrf
<input type="number" name="progress_percent" min="0" max="100" value="{{ $section->progress_percent }}" class="form-control form-control-sm"><span class="align-self-center">%</span><button class="btn btn-sm btn-primary">Actualizar</button></form></div></div>
<div class="card"><div class="card-header bg-white fw-semibold">Sesiones de asistencia</div><ul class="list-group list-group-flush small">
@forelse($sessions as $s)<li class="list-group-item d-flex justify-content-between"><a href="{{ route('teacher.attendance', [$section, 'date'=>$s->session_date->format('Y-m-d')]) }}">{{ $s->session_date->format('d/m/Y') }} {{ $s->topic }}</a><span class="badge text-bg-{{ $s->absences ? 'warning':'light' }}">{{ $s->absences }} F</span></li>
@empty<li class="list-group-item text-muted">Sin sesiones.</li>@endforelse</ul></div></div></div>
@endsection
