@extends('layouts.app')
@section('title', 'Estudiantes')
@section('content')
<div class="card"><div class="card-body">
<form class="row g-2 mb-3"><div class="col-md-3"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Código, DNI o apellido"></div>
<div class="col-md-4"><select name="program" class="form-select form-select-sm" data-autosubmit><option value="">Programa: todos</option>@foreach($programs as $p)<option value="{{ $p->id }}" @selected(request('program')==$p->id)>{{ $p->name }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="status" class="form-select form-select-sm" data-autosubmit><option value="">Estado: todos</option>@foreach(['activo','retirado','egresado','licencia'] as $s)<option @selected(request('status')==$s)>{{ $s }}</option>@endforeach</select></div>
<div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button></div>
<div class="col text-end small text-muted">Los estudiantes se crean desde Admisión o importación REGISTRA.</div></form>
<div class="table-responsive"><table class="table table-sm table-hover align-middle"><thead><tr><th>Código</th><th>DNI</th><th>Estudiante</th><th>Programa</th><th>Ingreso</th><th>Estado</th></tr></thead><tbody>
@forelse($rows as $s)<tr><td><a href="{{ route('students.show', $s) }}">{{ $s->code }}</a></td><td>{{ $s->dni }}</td><td>{{ $s->full_name }}</td><td>{{ $s->program->name }}</td><td>{{ $s->admission_period }}</td><td>{{ $s->status }}</td></tr>
@empty<tr><td colspan="6" class="text-center text-muted">Sin resultados.</td></tr>@endforelse</tbody></table></div>{{ $rows->links() }}</div></div>
@endsection
