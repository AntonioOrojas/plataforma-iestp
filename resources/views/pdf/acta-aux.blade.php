@extends('pdf.layout')
@section('body')
<h1>ACTA AUXILIAR DE EVALUACIÓN</h1>
<p><b>{{ $s->unit->code }} - {{ $s->unit->name }}</b> · {{ $s->group->program->name }} · {{ \App\Services\RegistraService::romanOf($s->group->semester) }}-{{ $s->group->section }} · {{ $s->period->code }} · Docente: {{ $s->teacher?->full_name }} · Sesiones registradas: {{ $sessions }}</p>
<table><tr><th>N°</th><th>Estudiante</th>@foreach($s->indicators as $i)<th>{{ $i->name }} ({{ (float)$i->weight }}%)</th>@endforeach<th>Promedio</th><th>% Asist.</th><th>Estado</th></tr>
@foreach($rows as $eu)@php($g=$eu->grades->keyBy('evaluation_indicator_id'))<tr><td class="c">{{ $loop->iteration }}</td><td>{{ $eu->enrollment->student->full_name }}</td>
@foreach($s->indicators as $i)<td class="c">{{ isset($g[$i->id]) ? (float)$g[$i->id]->score : '' }}</td>@endforeach
<td class="c {{ $eu->final_grade !== null && $eu->final_grade < $passing ? 'fail':'' }}">{{ $eu->final_grade !== null ? (int)$eu->final_grade : '' }}</td><td class="c">{{ $sessions ? round($eu->present*100/$sessions) : '' }}%</td><td>{{ $eu->status }}</td></tr>@endforeach</table>
@endsection
