@extends('pdf.layout')
@section('body')
<h1>CARGO DE RECEPCIÓN · MESA DE PARTES VIRTUAL</h1>
<table class="nob"><tr><td><b>Expediente:</b> {{ $p->code }}</td><td><b>Fecha y hora:</b> {{ $p->created_at->format('d/m/Y H:i') }}</td></tr>
<tr><td><b>Solicitante:</b> {{ $p->requester_name }} ({{ $p->requester_document }})</td><td><b>Tipo:</b> {{ $p->type }} · {{ $p->folios }} folio(s)</td></tr>
<tr><td colspan="2"><b>Asunto:</b> {{ $p->subject }}</td></tr><tr><td colspan="2"><b>Estado actual:</b> {{ $p->status }}</td></tr></table>
<p class="small">Seguimiento: {{ route('public.tracking') }}</p>
@endsection
