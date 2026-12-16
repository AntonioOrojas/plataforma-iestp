@extends('layouts.app')
@section('title', 'Mi carga académica')
@section('content')
@forelse($sections as $period => $list)
<h2 class="h6 mt-2">Periodo {{ $period }}</h2>
<div class="row g-3 mb-3">@foreach($list as $cs)
<div class="col-md-6 col-xl-4"><div class="card h-100"><div class="card-body">
<div class="fw-semibold">{{ $cs->unit->name }}</div><div class="small text-muted">{{ $cs->group->program->name }} · {{ \App\Services\RegistraService::romanOf($cs->group->semester) }}-{{ $cs->group->section }} · {{ $cs->enrollment_units_count }} estudiantes</div>
<div class="small mt-1">@foreach($cs->schedules as $h){{ ['','Lun','Mar','Mié','Jue','Vie','Sáb','Dom'][$h->weekday] }} {{ substr($h->starts_at,0,5) }}-{{ substr($h->ends_at,0,5) }} {{ $h->room }}; @endforeach</div>
<div class="progress my-2" style="height:6px"><div class="progress-bar" style="width:{{ $cs->progress_percent }}%"></div></div>
<a href="{{ route('teacher.show', $cs) }}" class="btn btn-sm btn-primary">Gestionar</a> <a href="{{ route('aula.course', $cs) }}" class="btn btn-sm btn-outline-primary">Aula virtual</a>
@if($cs->grades_closed)<span class="badge text-bg-secondary">Notas cerradas</span>@endif
</div></div></div>@endforeach</div>
@empty<div class="alert alert-info">No tiene carga académica asignada.</div>@endforelse
@endsection
