@extends('layouts.app')
@section('title', 'Seguimiento del aula virtual y avance docente')
@section('content')
<form class="row g-2 mb-3"><div class="col-md-2"><select name="period" class="form-select form-select-sm" data-autosubmit>@foreach($periods as $p)<option value="{{ $p->id }}" @selected($p->id==$periodId)>{{ $p->code }}</option>@endforeach</select></div></form>
<div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>UD</th><th>Grupo</th><th>Docente</th><th>Est.</th><th>Avance curricular</th><th>Recursos</th><th>Vistas</th><th>Actividades</th><th>Cumplimiento entregas</th><th>Sesiones asist.</th><th></th></tr></thead><tbody>
@foreach($rows as $c)<tr><td>{{ $c->unit->name }}</td><td>{{ $c->group->program->code }} {{ \App\Services\RegistraService::romanOf($c->group->semester) }}-{{ $c->group->section }}</td><td class="small">{{ $c->teacher?->full_name }}</td><td>{{ $c->students }}</td>
<td style="min-width:110px"><div class="progress" style="height:14px"><div class="progress-bar" style="width:{{ $c->progress_percent }}%">{{ $c->progress_percent }}%</div></div></td>
<td>{{ $c->resources }}</td><td>{{ $c->views }}</td><td>{{ $c->activities_count }}</td><td>{{ $c->completion !== null ? $c->completion.'%' : '—' }}</td><td>{{ $c->attendance_sessions_count }}</td>
<td><a class="btn btn-sm btn-outline-primary" href="{{ route('aula.tracking', $c) }}">Estudiantes</a></td></tr>@endforeach</tbody></table></div></div>
@endsection
