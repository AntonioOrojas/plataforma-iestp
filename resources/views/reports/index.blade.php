@extends('layouts.app')
@section('title', 'Actas, boletas y reportes académicos')
@section('content')
<form class="row g-2 mb-3"><div class="col-md-2"><select name="period" class="form-select form-select-sm" data-autosubmit>@foreach($periods as $p)<option value="{{ $p->id }}" @selected($p->id==$periodId)>{{ $p->code }}</option>@endforeach</select></div></form>
<div class="card mb-3"><div class="card-header bg-white fw-semibold">Orden de mérito</div><div class="card-body">
<form action="{{ route('reports.merit') }}" class="row g-2"><input type="hidden" name="period" value="{{ $periodId }}">
<div class="col-md-5"><select name="program" class="form-select form-select-sm" required>@foreach($programs as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="semester" class="form-select form-select-sm"><option value="">Todos los per. acad.</option>@foreach(range(1,6) as $n)<option value="{{ $n }}">{{ \App\Services\RegistraService::romanOf($n) }}</option>@endforeach</select></div>
<div class="col-auto"><button class="btn btn-sm btn-primary">Ver</button> <button class="btn btn-sm btn-outline-secondary" name="pdf" value="1" formtarget="_blank">PDF</button></div></form></div></div>
<div class="card"><div class="card-header bg-white fw-semibold">Actas por unidad didáctica · estadísticas de aprobación</div><div class="table-responsive"><table class="table table-sm align-middle mb-0">
<thead><tr><th>Prog.</th><th>Grupo</th><th>Unidad didáctica</th><th>Docente</th><th>Matr.</th><th>Aprob.</th><th>Desaprob.</th><th>% aprob.</th><th>Notas</th><th>Actas</th></tr></thead><tbody>
@foreach($sections as $c)<tr><td>{{ $c->group->program->code }}</td><td>{{ \App\Services\RegistraService::romanOf($c->group->semester) }}-{{ $c->group->section }}</td><td>{{ $c->unit->name }}</td><td class="small">{{ $c->teacher?->full_name }}</td>
<td>{{ $c->enrolled }}</td><td>{{ $c->approved }}</td><td>{{ $c->failed }}</td><td>{{ $c->enrolled ? round($c->approved*100/$c->enrolled) : 0 }}%</td>
<td>{!! $c->grades_closed ? '<span class="badge text-bg-secondary">Cerradas</span>' : '<span class="badge text-bg-warning">Abiertas</span>' !!}</td>
<td class="text-nowrap"><a target="_blank" class="btn btn-sm btn-outline-secondary" href="{{ route('reports.acta-aux', $c) }}">Auxiliar</a>@if($c->grades_closed) <a target="_blank" class="btn btn-sm btn-outline-success" href="{{ route('reports.acta', $c) }}">Oficial</a>
@can('academico.actas')<form method="post" action="{{ route('reports.reopen', $c) }}" class="d-inline-flex gap-1 mt-1">@csrf<input name="reason" class="form-control form-control-sm" placeholder="Motivo de rectificación" minlength="10" required><button class="btn btn-sm btn-outline-danger" data-confirm="¿Reabrir el registro de notas de esta UD?">Reabrir</button></form>@endcan @endif</td></tr>@endforeach
</tbody></table></div></div>
<p class="small text-muted mt-2">Boletas de notas y récord: desde la ficha del estudiante o su matrícula.</p>
@endsection
