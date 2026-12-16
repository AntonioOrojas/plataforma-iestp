@extends('pdf.layout')
@section('body')
<h1>RECIBO DE INGRESO {{ $d->series }}-{{ str_pad($d->number,6,'0',STR_PAD_LEFT) }}</h1>
@if($d->status==='anulado')<h1 style="color:#b00">ANULADO · {{ $d->void_reason }}</h1>@endif
<table class="nob"><tr><td><b>Fecha:</b> {{ $d->issued_on->format('d/m/Y') }}</td><td><b>Medio:</b> {{ $d->payment_method }} {{ $d->operation_number }}</td></tr>
<tr><td colspan="2"><b>Recibí de:</b> {{ $d->payer_name }} · {{ $d->payer_document }}</td></tr></table>
<table style="margin-top:6px"><tr><th>Cant.</th><th>Descripción</th><th class="r">Importe S/</th></tr>
@foreach($d->items as $it)<tr><td class="c">{{ $it->quantity }}</td><td>{{ $it->description }}</td><td class="r">{{ number_format($it->amount * $it->quantity,2) }}</td></tr>@endforeach
<tr><th colspan="2" class="r">TOTAL</th><th class="r">{{ number_format($d->total,2) }}</th></tr></table>
<p class="small">Cajero: {{ $d->issuer->name }}. Documento interno de control de ingresos.</p>
@endsection
