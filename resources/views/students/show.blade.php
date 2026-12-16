@extends('layouts.app')
@section('title', $s->full_name)
@section('content')
<div class="card mb-3"><div class="card-body d-flex flex-wrap gap-4 align-items-start">
<div><div class="text-muted small">Código</div><div class="fw-bold">{{ $s->code }}</div></div>
<div><div class="text-muted small">DNI</div>{{ $s->dni }}</div>
<div><div class="text-muted small">Programa / Plan</div>{{ $s->program->name }}<div class="small">{{ $s->studyPlan?->name }}</div></div>
<div><div class="text-muted small">Estado</div>{{ $s->status }}</div>
<div><div class="text-muted small">Usuario</div>{{ $s->user?->email ?? 'sin cuenta' }}</div>
<div class="ms-auto no-print"><a class="btn btn-sm btn-outline-primary" href="{{ route('students.edit', $s) }}"><i class="bi bi-pencil"></i> Editar</a>
<a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.record', $s) }}"><i class="bi bi-file-pdf"></i> Récord PDF</a>
@can('tesoreria.gestionar')<a class="btn btn-sm btn-outline-success" href="{{ route('treasury.student', $s) }}"><i class="bi bi-cash"></i> Estado de cuenta</a>@endcan</div>
</div></div>
<div class="card mb-3"><div class="card-header bg-white fw-semibold">Historial de matrículas</div><table class="table table-sm mb-0"><thead><tr><th>Periodo</th><th>Per. acad.</th><th>Grupo</th><th>Tipo</th><th>Origen</th><th>Estado</th><th></th></tr></thead><tbody>
@foreach($s->enrollments->sortByDesc('period.code') as $e)<tr><td>{{ $e->period->code }}</td><td>{{ \App\Services\RegistraService::romanOf($e->semester) }}</td><td>{{ $e->group?->section }}</td><td>{{ $e->type }}</td><td>{{ $e->source }}</td><td>{{ $e->status }}</td>
<td class="text-end"><a href="{{ route('enrollments.show', $e) }}" class="btn btn-sm btn-outline-primary">Ver</a></td></tr>@endforeach</tbody></table></div>
@include('students._record')
@endsection
