@extends('layouts.app')
@section('title', 'Evaluaciones · '.$section->unit->name)
@section('content')
<div class="card mb-3"><div class="card-header bg-white fw-semibold">Indicadores de logro / sistema de evaluación ({{ $section->evaluation_system }})</div><div class="card-body">
@if($section->grades_closed)<div class="alert alert-secondary mb-0">Notas cerradas.</div>@else
<form method="post" action="{{ route('teacher.indicators', $section) }}">@csrf<div class="row g-2">
@php($inds = $section->indicators->count() ? $section->indicators : collect([null,null,null]))
@foreach($inds as $i => $ind)<div class="col-md-4 d-flex gap-1"><input type="hidden" name="indicators[{{ $i }}][id]" value="{{ $ind?->id }}"><input name="indicators[{{ $i }}][name]" value="{{ $ind?->name ?? 'Indicador '.($i+1) }}" class="form-control form-control-sm"><input type="number" step="0.01" name="indicators[{{ $i }}][weight]" value="{{ $ind?->weight ?? round(100/3,2) }}" class="form-control form-control-sm" style="max-width:90px" title="Peso %"></div>@endforeach
<div class="col-md-4 d-flex gap-1"><input name="indicators[{{ $inds->count() }}][name]" placeholder="Agregar indicador (opcional)" class="form-control form-control-sm"><input type="number" step="0.01" name="indicators[{{ $inds->count() }}][weight]" class="form-control form-control-sm" style="max-width:90px" placeholder="%"></div>
</div><div class="form-text">La suma de pesos debe ser 100%. Para eliminar un indicador, borre su nombre.</div><button class="btn btn-sm btn-outline-primary mt-2">Guardar indicadores</button></form>@endif
</div></div>
@if($section->indicators->count())
<div class="card"><div class="card-body"><form method="post" action="{{ route('teacher.grades.store', $section) }}">@csrf
<div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Estudiante</th>@foreach($section->indicators as $ind)<th class="text-center">{{ $ind->name }}<div class="small fw-normal">{{ (float)$ind->weight }}%</div></th>@endforeach<th>Promedio</th></tr></thead><tbody>
@foreach($students as $eu)@php($g = $eu->grades->keyBy('evaluation_indicator_id'))<tr><td>{{ $eu->enrollment->student->full_name }}</td>
@foreach($section->indicators as $ind)<td><input type="number" min="0" max="20" step="1" name="scores[{{ $eu->id }}][{{ $ind->id }}]" value="{{ isset($g[$ind->id]) ? (float)$g[$ind->id]->score : '' }}" class="form-control form-control-sm text-center" @disabled($section->grades_closed)></td>@endforeach
<td @class(['grade-ok'=>$eu->final_grade>=$passing,'grade-fail'=>$eu->final_grade!==null && $eu->final_grade<$passing])>{{ $eu->final_grade !== null ? (int)$eu->final_grade : '—' }}</td></tr>@endforeach</tbody></table></div>
@unless($section->grades_closed)<button class="btn btn-primary">Guardar notas</button>
<button class="btn btn-outline-danger" name="close" value="1" data-confirm="Al cerrar, las notas no podrán modificarse y se generará el acta oficial. ¿Continuar?">Guardar y cerrar notas</button>@endunless
<a class="btn btn-light" href="{{ route('teacher.show', $section) }}">Volver</a></form></div></div>@endif
@endsection
