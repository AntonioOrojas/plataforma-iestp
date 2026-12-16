@extends('layouts.app')
@section('title', 'Orden de mérito · '.$program->name.' · '.$period->code)
@section('content')
<div class="card"><table class="table table-sm mb-0"><thead><tr><th>Puesto</th><th>Código</th><th>Estudiante</th><th>Per.</th><th>Créditos</th><th>Promedio ponderado</th><th>UD desaprobadas</th><th>Pendientes</th></tr></thead><tbody>
@foreach($rows as $i => $r)<tr><td>{{ $r->promedio !== null ? $i+1 : '—' }}</td><td>{{ $r->code }}</td><td>{{ $r->last_name }}, {{ $r->first_name }}</td><td>{{ \App\Services\RegistraService::romanOf($r->semester) }}</td><td>{{ $r->creditos }}</td><td class="fw-semibold">{{ $r->promedio ?? '—' }}</td><td>{{ $r->desaprobadas }}</td><td>{{ $r->pendientes }}</td></tr>@endforeach
</tbody></table></div>
@endsection
