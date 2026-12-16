@extends('layouts.app')
@section('title', 'Expediente '.$p->code)
@section('content')
<div class="row g-3"><div class="col-lg-7"><div class="card"><div class="card-body small">
<div class="d-flex justify-content-between"><b>{{ $types[$p->type] ?? $p->type }} · {{ $p->subject }}</b><span class="badge text-bg-info">{{ $p->status }}</span></div>
<div class="text-muted">{{ $p->requester_name }} · {{ $p->requester_document }} · {{ $p->requester_email }} · {{ $p->folios }} folio(s) · {{ $p->created_at->format('d/m/Y H:i') }}</div>
<p class="mt-2" style="white-space:pre-line">{{ $p->body }}</p>@if($p->attachment_path)<a href="{{ route('procedures.attachment', $p) }}"><i class="bi bi-paperclip"></i> Documento adjunto</a>@endif</div></div>
<div class="card mt-3"><div class="card-header bg-white fw-semibold">Hoja de ruta</div><ul class="list-group list-group-flush small">@foreach($p->movements as $m)<li class="list-group-item">{{ $m->created_at->format('d/m/Y H:i') }} · <b>{{ $m->action }}</b> · {{ $m->fromUser?->name ?? 'Solicitante' }} @if($m->toUser)→ {{ $m->toUser->name }}@endif<div>{{ $m->note }}</div>@if($m->attachment_path)<a href="{{ route('procedures.attachment', [$p, $m->id]) }}">adjunto</a>@endif</li>@endforeach</ul></div></div>
@if(auth()->user()->hasPermission('mesa.gestionar') || $p->current_user_id === auth()->id())
<div class="col-lg-5"><div class="card"><div class="card-header bg-white fw-semibold">Derivar / atender</div><div class="card-body"><form method="post" action="{{ route('procedures.move', $p) }}" enctype="multipart/form-data">@csrf
<select name="action" class="form-select form-select-sm mb-2"><option value="derivacion">Derivar</option><option value="atencion">Atender (finalizar)</option><option value="observacion">Observar</option><option value="archivo">Archivar</option></select>
<select name="to_user_id" class="form-select form-select-sm mb-2"><option value="">Derivar a…</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
<textarea name="note" class="form-control form-control-sm mb-2" rows="3" required placeholder="Proveído / respuesta"></textarea><input type="file" name="attachment" class="form-control form-control-sm mb-2"><button class="btn btn-sm btn-primary">Registrar</button></form></div></div></div>@endif</div>
@endsection
