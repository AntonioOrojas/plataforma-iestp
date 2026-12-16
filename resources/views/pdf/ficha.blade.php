@extends('pdf.layout')
@section('body')
<h1>FICHA DE MATRÍCULA {{ $e->period->code }}</h1>
<table class="nob"><tr><td><b>Estudiante:</b> {{ $e->student->full_name }}</td><td><b>Código:</b> {{ $e->student->code }}</td><td><b>DNI:</b> {{ $e->student->dni }}</td></tr>
<tr><td><b>Programa:</b> {{ $e->student->program->name }}</td><td><b>Periodo académico:</b> {{ \App\Services\RegistraService::romanOf($e->semester) }}</td><td><b>Sección/turno:</b> {{ $e->group?->section }} / {{ $e->group?->shift }}</td></tr>
<tr><td><b>Tipo:</b> {{ $e->type }}</td><td><b>Fecha:</b> {{ $e->enrolled_on->format('d/m/Y') }}</td><td><b>Estado:</b> {{ $e->status }}</td></tr></table>
<h2>Unidades didácticas</h2>
<table><tr><th>N°</th><th>Código</th><th>Unidad didáctica</th><th>Créditos</th><th>Horas</th><th>Docente</th><th>Horario</th><th>Estado</th></tr>
@foreach($e->units as $u)<tr><td class="c">{{ $loop->iteration }}</td><td>{{ $u->courseSection->unit->code }}</td><td>{{ $u->courseSection->unit->name }}</td><td class="c">{{ $u->courseSection->unit->credits }}</td>
<td class="c">{{ $u->courseSection->unit->theory_hours + $u->courseSection->unit->practice_hours }}</td><td>{{ $u->courseSection->teacher?->full_name }}</td>
<td class="small">@foreach($u->courseSection->schedules as $h){{ ['','Lu','Ma','Mi','Ju','Vi','Sá','Do'][$h->weekday] }} {{ substr($h->starts_at,0,5) }}-{{ substr($h->ends_at,0,5) }} @endforeach</td><td>{{ $u->status }}</td></tr>@endforeach
<tr><th colspan="3" class="r">Total créditos</th><th class="c">{{ $e->units->where('status','matriculado')->sum(fn($u)=>$u->courseSection->unit->credits) }}</th><th colspan="4"></th></tr></table>
<table class="sign"><tr><td>______________________<br>Estudiante</td><td>______________________<br>Secretaría Académica</td></tr></table>
@endsection
