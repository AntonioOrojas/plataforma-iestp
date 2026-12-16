@extends('layouts.app')
@section('title', 'Bolsa laboral')
@section('content')
<div class="row g-3"><div class="col-lg-7">
@forelse($offers as $o)<div class="card mb-2"><div class="card-body"><div class="d-flex justify-content-between"><div><b>{{ $o->title }}</b> · {{ $o->company->name }}</div><span class="badge text-bg-light">{{ $o->modality }} · {{ $o->contract_type }}</span></div>
<div class="small text-muted">{{ $o->location }} @if($o->salary)· S/ {{ number_format($o->salary,2) }}@endif @if($o->closes_on)· cierra {{ $o->closes_on->format('d/m/Y') }}@endif · {{ $o->vacancies }} vacante(s)</div>
<p class="small mt-2 mb-1" style="white-space:pre-line">{{ $o->description }}</p>@if($o->requirements)<p class="small mb-1"><b>Requisitos:</b> {{ $o->requirements }}</p>@endif
@if($applied->contains('job_offer_id', $o->id))<span class="badge text-bg-success">Ya postulaste</span>@else
<form method="post" action="{{ route('jobs.apply', $o) }}" class="d-flex gap-2">@csrf<input name="cover_letter" class="form-control form-control-sm" placeholder="Mensaje breve (opcional)"><button class="btn btn-sm btn-primary">Postular</button></form>@endif</div></div>
@empty<div class="alert alert-light">No hay ofertas vigentes para su programa.</div>@endforelse
</div><div class="col-lg-5">
<div class="card mb-3"><div class="card-header bg-white fw-semibold">Mis postulaciones</div><ul class="list-group list-group-flush small">@forelse($applied as $a)<li class="list-group-item d-flex justify-content-between">{{ $a->offer->title }} · {{ $a->offer->company->name }}<span class="badge text-bg-info">{{ $a->status }}</span></li>@empty<li class="list-group-item text-muted">Sin postulaciones.</li>@endforelse</ul></div>
<div class="card"><div class="card-header bg-white fw-semibold">Mi CV</div><div class="card-body"><form method="post" action="{{ route('jobs.cv') }}" enctype="multipart/form-data">@csrf
@foreach(['profile'=>'Perfil profesional','education'=>'Formación','experience'=>'Experiencia','skills'=>'Habilidades'] as $f=>$l)<label class="form-label small">{{ $l }}</label><textarea name="{{ $f }}" class="form-control form-control-sm mb-2" rows="2">{{ $cv?->$f }}</textarea>@endforeach
<input name="linkedin" value="{{ $cv?->linkedin }}" class="form-control form-control-sm mb-2" placeholder="https://linkedin.com/in/..."><label class="form-label small">CV en PDF</label><input type="file" name="file" accept=".pdf" class="form-control form-control-sm mb-2">
@if($cv?->file_path)<a class="small" href="{{ route('jobs.cv.file', $cv) }}">Ver CV cargado</a>@endif<button class="btn btn-sm btn-primary d-block mt-2">Guardar CV</button></form></div></div></div></div>
@endsection
