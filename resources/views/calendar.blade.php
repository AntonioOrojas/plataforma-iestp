@extends('layouts.app')
@section('title', 'Calendario académico')
@section('content')
<div class="card"><div class="table-responsive"><table class="table mb-0">
<thead><tr><th>Fecha</th><th>Evento</th><th>Tipo</th><th>Periodo</th></tr></thead><tbody>
@forelse($events as $e)<tr @class(['table-light text-muted' => ($e->ends_on ?? $e->starts_on)->isPast()])>
<td class="text-nowrap">{{ $e->starts_on->format('d/m/Y') }}@if($e->ends_on) – {{ $e->ends_on->format('d/m/Y') }}@endif</td>
<td>{{ $e->title }}<div class="small text-muted">{{ $e->description }}</div></td><td><span class="badge text-bg-secondary">{{ $e->type }}</span></td><td>{{ $e->period?->code }}</td></tr>
@empty<tr><td colspan="4" class="text-center text-muted">Sin eventos.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
