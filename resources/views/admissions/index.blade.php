@extends('layouts.app')
@section('title', 'Admisión')
@section('content')
<div class="card"><div class="card-body">
<form class="row g-2 mb-3">
<div class="col-md-2"><select name="period" class="form-select form-select-sm" data-autosubmit>@foreach($periods as $p)<option value="{{ $p->id }}" @selected($p->id==$periodId)>{{ $p->code }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="program" class="form-select form-select-sm" data-autosubmit><option value="">Programa: todos</option>@foreach($programs as $p)<option value="{{ $p->id }}" @selected(request('program')==$p->id)>{{ $p->name }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="type" class="form-select form-select-sm" data-autosubmit><option value="">Modalidad: todas</option>@foreach($types as $k=>$v)<option value="{{ $k }}" @selected(request('type')==$k)>{{ $v }}</option>@endforeach</select></div>
<div class="col-md-2"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="DNI o apellido"></div>
<div class="col text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('admissions.report', ['period'=>$periodId]) }}"><i class="bi bi-bar-chart"></i> Reportes</a>
<a class="btn btn-sm btn-primary" href="{{ route('admissions.create') }}"><i class="bi bi-plus-lg"></i> Inscripción / traslado / reingreso</a></div></form>
<div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>DNI</th><th>Postulante</th><th>Programa</th><th>Modalidad</th><th>Puntaje</th><th>Estado</th><th>Código</th><th></th></tr></thead><tbody>
@forelse($rows as $a)<tr><td>{{ $a->dni }}</td><td>{{ $a->full_name }}</td><td>{{ $a->program->name }}</td><td>{{ $types[$a->type] ?? $a->type }}</td><td>{{ $a->score }}</td>
<td><span class="badge text-bg-{{ ['admitido'=>'success','no_admitido'=>'danger','anulado'=>'secondary'][$a->status] ?? 'info' }}">{{ $a->status }}</span></td><td>{{ $a->student?->code }}</td>
<td class="text-end text-nowrap">@unless($a->student_id)<form class="d-inline" method="post" action="{{ route('admissions.admit', $a) }}" data-confirm="¿Admitir y generar código de estudiante?">@csrf<button class="btn btn-sm btn-success">Admitir</button></form>@endunless
<a class="btn btn-sm btn-outline-primary" href="{{ route('admissions.edit', $a) }}"><i class="bi bi-pencil"></i></a></td></tr>
@empty<tr><td colspan="8" class="text-center text-muted">Sin inscripciones.</td></tr>@endforelse</tbody></table></div>{{ $rows->links() }}</div></div>
@endsection
