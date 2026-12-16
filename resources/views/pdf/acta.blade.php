@extends('pdf.layout')
@section('body')
<h1>ACTA DE EVALUACIÓN FINAL</h1>
<table class="nob"><tr><td><b>Programa:</b> {{ $s->group->program->name }}</td><td><b>Periodo lectivo:</b> {{ $s->period->code }}</td></tr>
<tr><td><b>Unidad didáctica:</b> {{ $s->unit->code }} - {{ $s->unit->name }}</td><td><b>Créditos:</b> {{ $s->unit->credits }} · <b>Per. acad.:</b> {{ \App\Services\RegistraService::romanOf($s->group->semester) }} · <b>Sección:</b> {{ $s->group->section }}</td></tr>
<tr><td><b>Módulo:</b> {{ $s->unit->module?->name }}</td><td><b>Docente:</b> {{ $s->teacher?->full_name }}</td></tr></table>
<table style="margin-top:6px"><tr><th>N°</th><th>Código</th><th>DNI</th><th>Apellidos y nombres</th><th>Nota (número)</th><th>Nota (letras)</th><th>Condición</th></tr>
@php($w=['cero','uno','dos','tres','cuatro','cinco','seis','siete','ocho','nueve','diez','once','doce','trece','catorce','quince','dieciséis','diecisiete','dieciocho','diecinueve','veinte'])
@foreach($rows as $eu)<tr><td class="c">{{ $loop->iteration }}</td><td>{{ $eu->enrollment->student->code }}</td><td>{{ $eu->enrollment->student->dni }}</td><td>{{ $eu->enrollment->student->full_name }}</td>
@if($eu->status==='retirado')<td class="c" colspan="2">RETIRADO ({{ $eu->withdrawal_type }})</td><td>—</td>
@else<td class="c {{ $eu->final_grade < $passing ? 'fail':'' }}">{{ str_pad((int)$eu->final_grade, 2, '0', STR_PAD_LEFT) }}</td><td>{{ $w[(int)$eu->final_grade] ?? '' }}</td><td>{{ $eu->approved ? 'Aprobado' : 'Desaprobado' }}</td>@endif</tr>@endforeach</table>
<p class="small">Matriculados: {{ $rows->count() }} · Aprobados: {{ $rows->where('approved',true)->count() }} · Desaprobados: {{ $rows->where('approved',false)->count() }} · Retirados: {{ $rows->where('status','retirado')->count() }} · Nota mínima aprobatoria: {{ $passing }}</p>
<table class="sign"><tr><td>______________________<br>Docente</td><td>______________________<br>Jefe de Unidad Académica</td><td>______________________<br>Secretario Académico</td></tr></table>
@endsection
