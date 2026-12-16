@extends('layouts.app')
@section('title', 'Mis matrículas y notas')
@section('content')
<div class="card mb-3"><div class="card-body d-flex flex-wrap gap-4"><div><div class="small text-muted">Código</div><b>{{ $s->code }}</b></div><div><div class="small text-muted">Programa</div>{{ $s->program->name }}</div>
<div><div class="small text-muted">Promedio ponderado</div><b>{{ $avg ?? '—' }}</b></div><div><div class="small text-muted">Avance curricular</div><b>{{ $progress['percent'] }}%</b></div></div></div>
@if($current)
<div class="card mb-3"><div class="card-header bg-white d-flex justify-content-between"><span class="fw-semibold">Periodo {{ $current->period->code }} · {{ \App\Services\RegistraService::romanOf($current->semester) }}-{{ $current->group?->section }}</span>
<span><a class="btn btn-sm btn-outline-secondary" target="_blank" href="{{ route('enrollments.ficha', $current) }}">Ficha de matrícula</a> <a class="btn btn-sm btn-outline-secondary" target="_blank" href="{{ route('reports.boleta', $current) }}">Boleta de notas</a></span></div>
<div class="table-responsive"><table class="table table-sm mb-0 align-middle"><thead><tr><th>Unidad didáctica</th><th>Docente</th><th>Evaluaciones</th><th>Promedio</th><th>Asistencia</th></tr></thead><tbody>
@foreach($current->units as $u)@php $g=$u->grades->keyBy('evaluation_indicator_id'); $at=($attendance[$u->id] ?? collect())->pluck('n','status'); @endphp<tr>
<td>{{ $u->courseSection->unit->name }}@if($u->status==='retirado') <span class="badge text-bg-secondary">retirado</span>@endif</td><td class="small">{{ $u->courseSection->teacher?->full_name }}</td>
<td class="small">@foreach($u->courseSection->indicators as $i){{ $i->name }}: <b>{{ isset($g[$i->id]) ? (float)$g[$i->id]->score : '—' }}</b>; @endforeach</td>
<td @class(['grade-ok'=>$u->approved===true,'grade-fail'=>$u->approved===false])>{{ $u->final_grade !== null ? (int)$u->final_grade : '—' }}</td>
<td class="small">A {{ $at['A'] ?? 0 }} · T {{ $at['T'] ?? 0 }} · J {{ $at['J'] ?? 0 }} · <span class="text-danger">F {{ $at['F'] ?? 0 }}</span></td></tr>@endforeach</tbody></table></div></div>
@endif
<div class="card mb-3"><div class="card-header bg-white fw-semibold">Historial de matrículas</div><table class="table table-sm mb-0">
@foreach($enrollments as $e)<tr><td>{{ $e->period->code }}</td><td>{{ \App\Services\RegistraService::romanOf($e->semester) }}</td><td>{{ $e->units->count() }} UD</td><td>{{ $e->status }}</td><td class="text-end"><a target="_blank" href="{{ route('reports.boleta', $e) }}">Boleta</a></td></tr>@endforeach</table></div>
@include('students._record')
<div class="mt-2"><a class="btn btn-sm btn-outline-secondary" target="_blank" href="{{ route('reports.record', $s) }}">Descargar récord de notas (PDF)</a></div>
@endsection
