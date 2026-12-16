@extends('layouts.app')
@section('title', 'Repositorio institucional / biblioteca virtual')
@section('content')
@if($report)<div class="row g-2 mb-3"><div class="col-md-3"><div class="card stat"><div class="card-body"><div class="num">{{ $report['month'] }}</div><div class="small text-muted">Consultas este mes</div></div></div></div>
<div class="col-md-3"><div class="card stat"><div class="card-body"><div class="num">{{ $report['users'] }}</div><div class="small text-muted">Usuarios distintos</div></div></div></div>
<div class="col-md-6"><div class="card"><div class="card-body small"><b>Más consultados:</b> @foreach($report['top'] as $t){{ $t->title }} ({{ $t->accesses_count }}); @endforeach</div></div></div></div>@endif
<form class="row g-2 mb-3"><div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Título, autor o palabra clave"></div>
<div class="col-md-2"><select name="type" class="form-select form-select-sm" data-autosubmit><option value="">Tipo: todos</option>@foreach(['documento','libro','video','tesis','revista'] as $t)<option @selected(request('type')==$t)>{{ $t }}</option>@endforeach</select></div>
<div class="col-md-4"><select name="program" class="form-select form-select-sm" data-autosubmit><option value="">Programa: todos</option>@foreach($programs as $p)<option value="{{ $p->id }}" @selected(request('program')==$p->id)>{{ $p->name }}</option>@endforeach</select></div>
<div class="col-auto"><button class="btn btn-sm btn-primary">Buscar</button></div></form>
<div class="row g-3">@forelse($items as $i)<div class="col-md-6 col-xl-4"><div class="card h-100"><div class="card-body">
<div class="small text-uppercase text-muted"><i class="bi bi-{{ ['libro'=>'book','video'=>'play-btn','documento'=>'file-earmark-text','tesis'=>'mortarboard','revista'=>'journal'][$i->type] ?? 'file' }}"></i> {{ $i->type }} @if($i->year)· {{ $i->year }}@endif</div>
<div class="fw-semibold">{{ $i->title }}</div><div class="small">{{ $i->authors }}</div><div class="small text-muted">{{ $i->program?->name }}</div>
<p class="small mt-1 mb-2">{{ \Illuminate\Support\Str::limit($i->abstract, 160) }}</p><a href="{{ route('repository.open', $i) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">Consultar</a></div></div></div>
@empty<div class="col"><div class="alert alert-light">Sin resultados.</div></div>@endforelse</div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
