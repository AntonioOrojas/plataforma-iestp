@extends('layouts.app')
@section('title', 'Ticket '.$t->code)
@section('content')
<div class="card mb-3"><div class="card-body"><div class="d-flex justify-content-between"><b>{{ $t->subject }}</b><span class="badge text-bg-info">{{ $t->status }}</span></div>
<div class="small text-muted">{{ $t->user->name }} · {{ $t->category }} · prioridad {{ $t->priority }} · {{ $t->created_at->format('d/m/Y H:i') }} @if($t->first_response_at)· 1ª respuesta en {{ $t->created_at->diffForHumans($t->first_response_at, true) }}@endif</div>
<p class="mt-2 mb-0" style="white-space:pre-line">{{ $t->description }}</p></div></div>
@foreach($t->messages as $m)<div class="card mb-2 {{ $m->user_id === $t->user_id ? '' : 'border-start border-primary border-3' }}"><div class="card-body py-2"><div class="small"><b>{{ $m->user->name }}</b> <span class="text-muted">{{ $m->created_at->format('d/m/Y H:i') }}</span></div><div style="white-space:pre-line">{{ $m->body }}</div></div></div>@endforeach
<div class="card"><div class="card-body"><form method="post" action="{{ route('support.reply', $t) }}">@csrf<textarea name="body" class="form-control mb-2" rows="3" required></textarea>
@if($agent)<select name="status" class="form-select form-select-sm w-auto d-inline-block">@foreach(['en_atencion','resuelto','cerrado','abierto'] as $s)<option @selected($t->status==$s)>{{ $s }}</option>@endforeach</select>@endif
<button class="btn btn-sm btn-primary">Responder</button></form></div></div>
@endsection
