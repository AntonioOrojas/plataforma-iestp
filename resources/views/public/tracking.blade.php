@extends('layouts.guest')
@section('width', 'col-md-8 col-lg-6')
@section('title', 'Seguimiento')
@section('content')
<h2 class="h5">Seguimiento de trámite o denuncia</h2>
<form method="post" action="{{ route('public.tracking.show') }}" class="row g-2 mb-3">@csrf
<div class="col-md-5"><input name="code" value="{{ $code ?? old('code') }}" class="form-control" placeholder="Código (EXP-… / DEN-…)" required></div>
<div class="col-md-5"><input name="token" value="{{ $token ?? '' }}" type="password" class="form-control" placeholder="Clave de seguimiento" required autocomplete="off"></div>
<div class="col-md-2"><button class="btn btn-primary w-100">Consultar</button></div></form>
@isset($item)
<div class="border rounded p-3"><div class="d-flex justify-content-between"><b>{{ $item->code }}</b><span class="badge text-bg-info">{{ $item->status }}</span></div>
<div class="small text-muted mb-2">Registrado: {{ $item->created_at->format('d/m/Y H:i') }} @if($item instanceof \App\Models\ProcedureRequest)· {{ $item->subject }}@endif</div>
<ul class="small mb-2">@if($item instanceof \App\Models\Complaint)@foreach($item->followups as $f)<li>{{ $f->created_at->format('d/m/Y H:i') }} · <b>{{ $f->status }}</b>: {{ $f->note }}</li>@endforeach
@else @foreach($item->movements as $m)<li>{{ $m->created_at->format('d/m/Y H:i') }} · <b>{{ $m->action }}</b>@if(in_array($m->action,['registro','observacion','atencion'])): {{ $m->note }}@endif</li>@endforeach @endif</ul>
<form method="post" action="{{ route('public.tracking.constancia') }}">@csrf<input type="hidden" name="code" value="{{ $code }}"><input type="hidden" name="token" value="{{ $token }}"><button class="btn btn-sm btn-outline-secondary">Descargar constancia (PDF)</button></form></div>
@endisset
<div class="mt-3"><a href="{{ route('login') }}">&larr; Volver</a></div>
@endsection
