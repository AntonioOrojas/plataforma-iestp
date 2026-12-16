@extends('layouts.app')
@section('title', 'Inasistencias ≥ '.$max.'% · '.$section->unit->name)
@section('content')
<div class="card"><table class="table table-sm mb-0"><thead><tr><th>Estudiante</th><th>% faltas</th><th></th></tr></thead><tbody>
@forelse($rows as $r)<tr><td>{{ $r['enrollment_unit']->enrollment->student->full_name }}</td><td class="grade-fail">{{ $r['percent'] }}%</td>
<td>@can('matricula.gestionar')<a class="btn btn-sm btn-outline-danger" href="{{ route('enrollments.show', $r['enrollment_unit']->enrollment_id) }}">Retiro por reglamento</a>@endcan</td></tr>
@empty<tr><td colspan="3" class="text-muted text-center">Ningún estudiante supera el límite.</td></tr>@endforelse</tbody></table></div>
@endsection
