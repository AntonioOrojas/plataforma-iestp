@extends('layouts.app')
@section('title', 'Aula virtual')
@section('content')
<div class="row g-3">@forelse($sections as $cs)
<div class="col-md-6 col-xl-4"><a href="{{ route('aula.course', $cs) }}" class="text-decoration-none"><div class="card h-100"><div class="card-body">
<div class="fw-semibold text-dark">{{ $cs->unit->name }}</div><div class="small text-muted">{{ $cs->period->code }} · {{ \App\Services\RegistraService::romanOf($cs->group->semester) }}-{{ $cs->group->section }} · {{ $cs->teacher?->full_name }}</div>
</div></div></a></div>
@empty<div class="col"><div class="alert alert-info">No tiene cursos activos en el aula virtual.</div></div>@endforelse</div>
@endsection
