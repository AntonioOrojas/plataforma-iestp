@extends('layouts.app')
@section('title', 'Inicio')
@section('content')
<div class="row g-3 mb-3">
@foreach($stats as $label => $num)
  <div class="col-6 col-lg-3"><div class="card stat h-100"><div class="card-body"><div class="num">{{ $num }}</div><div class="text-muted small">{{ $label }}</div></div></div></div>
@endforeach
</div>
<div class="row g-3">
  <div class="col-lg-6"><div class="card h-100"><div class="card-header bg-white fw-semibold">Pendientes</div><ul class="list-group list-group-flush">
    @foreach(array_filter($pending, fn($v) => $v !== null) as $l => $n)<li class="list-group-item d-flex justify-content-between">{{ $l }}<span class="badge text-bg-{{ $n ? 'warning' : 'light' }}">{{ $n }}</span></li>@endforeach
    <li class="list-group-item small text-muted">Periodo activo: {{ $period?->code ?? 'ninguno abierto' }}</li>
  </ul></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-header bg-white fw-semibold">Próximos eventos</div><ul class="list-group list-group-flush">
    @forelse($events as $e)<li class="list-group-item"><span class="badge text-bg-info me-2">{{ $e->starts_on->format('d/m') }}</span>{{ $e->title }}</li>
    @empty<li class="list-group-item text-muted">Sin eventos programados.</li>@endforelse
  </ul></div></div>
</div>
@endsection
