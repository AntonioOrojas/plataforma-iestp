@extends('layouts.app')
@section('title', 'Estado de cuenta · '.$s->full_name)
@section('content')
@if(session('print'))<div class="alert alert-info"><a target="_blank" href="{{ route('treasury.pdf', session('print')) }}">Imprimir comprobante</a></div>@endif
<p>{{ $s->code }} · {{ $s->program->name }}</p>
@include('treasury._statement')
<div class="card mt-3"><div class="card-header bg-white fw-semibold">Registrar pago</div><div class="card-body">@include('treasury._issue')</div></div>
@endsection
