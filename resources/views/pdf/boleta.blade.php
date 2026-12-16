@extends('pdf.layout')
@section('body')
<h1>BOLETA DE NOTAS · {{ $e->period->code }}</h1>
<table class="nob"><tr><td><b>Estudiante:</b> {{ $e->student->full_name }} ({{ $e->student->code }})</td><td><b>Programa:</b> {{ $e->student->program->name }}</td></tr>
<tr><td><b>Periodo académico:</b> {{ \App\Services\RegistraService::romanOf($e->semester) }} · Sección {{ $e->group?->section }}</td><td><b>Promedio ponderado del periodo:</b> {{ $avg ?? '—' }}</td></tr></table>
<table style="margin-top:6px"><tr><th>Código</th><th>Unidad didáctica</th><th>Créditos</th><th>Docente</th><th>Nota</th><th>Condición</th></tr>
@foreach($e->units as $u)<tr><td>{{ $u->courseSection->unit->code }}</td><td>{{ $u->courseSection->unit->name }}</td><td class="c">{{ $u->courseSection->unit->credits }}</td><td>{{ $u->courseSection->teacher?->full_name }}</td>
<td class="c {{ $u->approved===false?'fail':'' }}">{{ $u->status==='retirado' ? 'RET' : ($u->final_grade !== null ? (int)$u->final_grade : '—') }}</td><td>{{ $u->status==='retirado' ? 'Retirado' : ($u->approved===null ? 'En curso' : ($u->approved ? 'Aprobado':'Desaprobado')) }}</td></tr>@endforeach</table>
<p class="small">Escala vigesimal. Nota mínima aprobatoria: {{ $passing }}.</p>
@endsection
