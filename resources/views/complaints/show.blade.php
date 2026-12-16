@extends('layouts.app')
@section('title', 'Denuncia '.$c->code)
@section('content')
<div class="row g-3"><div class="col-lg-7"><div class="card"><div class="card-body">
<dl class="row small mb-0"><dt class="col-4">Tipo</dt><dd class="col-8">{{ $categories[$c->category] ?? $c->category }}</dd>
<dt class="col-4">Denunciante</dt><dd class="col-8">{{ $c->anonymous ? 'Anónimo' : $c->reporter_name }} {{ $c->reporter_email }} {{ $c->reporter_phone }}</dd>
<dt class="col-4">Fecha / lugar del hecho</dt><dd class="col-8">{{ $c->incident_date?->format('d/m/Y') }} {{ $c->incident_place }}</dd>
<dt class="col-4">Denunciado(s)</dt><dd class="col-8">{{ $c->accused }}</dd><dt class="col-4">Descripción</dt><dd class="col-8" style="white-space:pre-line">{{ $c->description }}</dd>
@if($c->attachment_path)<dt class="col-4">Evidencia</dt><dd class="col-8"><a href="{{ route('complaints.attachment', $c) }}">Descargar</a></dd>@endif</dl></div></div>
<div class="card mt-3"><div class="card-header bg-white fw-semibold">Historial de seguimiento</div><ul class="list-group list-group-flush small">@foreach($c->followups->sortByDesc('id') as $f)<li class="list-group-item">{{ $f->created_at->format('d/m/Y H:i') }} · <b>{{ $f->status }}</b> · {{ $f->user?->name ?? 'Sistema' }} @unless($f->visible_to_reporter)<span class="badge text-bg-secondary">interno</span>@endunless<div>{{ $f->note }}</div></li>@endforeach</ul></div></div>
<div class="col-lg-5"><div class="card"><div class="card-header bg-white fw-semibold">Formulario de seguimiento</div><div class="card-body"><form method="post" action="{{ route('complaints.followup', $c) }}">@csrf
<select name="status" class="form-select form-select-sm mb-2">@foreach(['registrada','en_investigacion','derivada','resuelta','archivada'] as $s)<option @selected($c->status==$s)>{{ $s }}</option>@endforeach</select>
<select name="assigned_to" class="form-select form-select-sm mb-2"><option value="">Responsable…</option>@foreach($staff as $u)<option value="{{ $u->id }}" @selected($c->assigned_to==$u->id)>{{ $u->name }}</option>@endforeach</select>
<textarea name="note" class="form-control form-control-sm mb-2" rows="4" required placeholder="Acciones realizadas"></textarea>
<div class="form-check mb-2"><input type="checkbox" class="form-check-input" name="visible_to_reporter" value="1" id="vis" checked><label for="vis" class="form-check-label small">Visible para el denunciante</label></div>
<button class="btn btn-sm btn-primary">Registrar</button></form></div></div></div></div>
@endsection
