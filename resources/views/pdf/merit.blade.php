@extends('pdf.layout')
@section('body')
<h1>CUADRO DE ORDEN DE MÉRITO</h1>
<p>{{ $program->name }} · Periodo {{ $period->code }} @if($semester)· Periodo académico {{ \App\Services\RegistraService::romanOf($semester) }}@endif</p>
<table><tr><th>Puesto</th><th>Código</th><th>Apellidos y nombres</th><th>Per.</th><th>Créditos</th><th>Promedio ponderado</th></tr>
@foreach($rows as $i => $r)<tr><td class="c">{{ $r->promedio !== null ? $i+1 : '—' }}</td><td>{{ $r->code }}</td><td>{{ $r->last_name }}, {{ $r->first_name }}</td><td class="c">{{ \App\Services\RegistraService::romanOf($r->semester) }}</td><td class="c">{{ $r->creditos }}</td><td class="c">{{ $r->promedio ?? '—' }}</td></tr>@endforeach</table>
<table class="sign"><tr><td>______________________<br>Secretario Académico</td><td>______________________<br>Director General</td></tr></table>
@endsection
