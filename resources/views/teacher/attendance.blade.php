@extends('layouts.app')
@section('title', 'Asistencia · '.$section->unit->name)
@section('content')
<div class="card"><div class="card-body">
<form method="post" action="{{ route('teacher.attendance.store', $section) }}">@csrf
<div class="row g-2 mb-3"><div class="col-md-3"><label class="form-label small">Fecha</label><input type="date" name="session_date" value="{{ $date->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" class="form-control form-control-sm"></div>
<div class="col-md-9"><label class="form-label small">Tema / sesión</label><input name="topic" value="{{ $session->topic }}" class="form-control form-control-sm"></div></div>
<div class="small text-muted mb-2">A = asistió · T = tardanza · J = justificada · F = falta</div>
<table class="table table-sm align-middle"><thead><tr><th>Estudiante</th><th>Estado</th><th>Observación</th></tr></thead><tbody>
@foreach($students as $eu)@php($cur = $marks[$eu->id]->status ?? 'A')<tr><td>{{ $eu->enrollment->student->full_name }}</td>
<td class="text-nowrap">@foreach(['A','T','J','F'] as $st)<input type="radio" class="btn-check" name="status[{{ $eu->id }}]" id="s{{ $eu->id }}{{ $st }}" value="{{ $st }}" @checked($cur===$st)><label class="btn btn-sm btn-outline-{{ ['A'=>'success','T'=>'warning','J'=>'info','F'=>'danger'][$st] }}" for="s{{ $eu->id }}{{ $st }}">{{ $st }}</label> @endforeach</td>
<td><input name="note[{{ $eu->id }}]" value="{{ $marks[$eu->id]->note ?? '' }}" class="form-control form-control-sm"></td></tr>@endforeach</tbody></table>
<button class="btn btn-primary">Guardar asistencia</button> <a class="btn btn-light" href="{{ route('teacher.show', $section) }}">Volver</a></form></div></div>
@endsection
