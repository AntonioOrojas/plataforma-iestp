@extends('layouts.app')
@section('title', 'Seguimiento académico · '.$cs->unit->name)
@section('content')
<div class="card"><table class="table table-sm mb-0"><thead><tr><th>Estudiante</th><th>Actividades entregadas</th><th>Prom. actividades</th><th>% faltas</th><th>Nota final</th><th>Alerta</th></tr></thead><tbody>
@foreach($rows as $r)@php($risk = $r['absence_pct'] >= 20 || ($r['activities'] && $r['delivered'] / $r['activities'] < .5))<tr><td>{{ $r['student']->full_name }}</td><td>{{ $r['delivered'] }}/{{ $r['activities'] }}</td><td>{{ $r['avg_score'] !== null ? round($r['avg_score'],1) : '—' }}</td><td>{{ $r['absence_pct'] }}%</td><td>{{ $r['final'] !== null ? (int)$r['final'] : '—' }}</td>
<td>@if($risk)<span class="badge text-bg-warning">Riesgo</span>@endif</td></tr>@endforeach</tbody></table></div>
@endsection
