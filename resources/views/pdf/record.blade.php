@extends('pdf.layout')
@section('body')
<h1>RÉCORD ACADÉMICO</h1>
<p><b>{{ $s->full_name }}</b> · Código {{ $s->code }} · DNI {{ $s->dni }} · {{ $s->program->name }} · Plan {{ $s->studyPlan?->name }}<br>
Promedio ponderado acumulado: <b>{{ $avg ?? '—' }}</b> · Avance curricular: <b>{{ $progress['percent'] }}%</b> ({{ $progress['approved_credits'] }}/{{ $progress['total_credits'] }} créditos)</p>
<table><tr><th>Periodo</th><th>Código</th><th>Unidad didáctica</th><th>Créditos</th><th>Nota</th><th>Condición</th></tr>
@foreach($record as $period => $units)@foreach($units as $eu)<tr><td>{{ $period }}</td><td>{{ $eu->courseSection->unit->code }}</td><td>{{ $eu->courseSection->unit->name }}</td><td class="c">{{ $eu->courseSection->unit->credits }}</td>
<td class="c">{{ $eu->status==='retirado' ? 'RET' : ($eu->final_grade !== null ? (int)$eu->final_grade : '—') }}</td><td>{{ $eu->status==='retirado' ? 'Retirado' : ($eu->approved===null ? 'En curso' : ($eu->approved ? 'Aprobado':'Desaprobado')) }}</td></tr>@endforeach @endforeach</table>
@endsection
