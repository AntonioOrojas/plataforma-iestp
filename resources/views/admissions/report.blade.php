@extends('layouts.app')
@section('title', 'Reportes de admisión')
@section('content')
<form class="row g-2 mb-3"><div class="col-md-2"><select name="period" class="form-select form-select-sm" data-autosubmit>@foreach($periods as $p)<option value="{{ $p->id }}" @selected($p->id==$periodId)>{{ $p->code }}</option>@endforeach</select></div>
<div class="col"><a class="btn btn-sm btn-success" href="{{ route('admissions.report', ['period'=>$periodId,'export'=>'xlsx']) }}"><i class="bi bi-file-earmark-excel"></i> Exportar Excel</a></div></form>
<div class="row g-3"><div class="col-lg-7"><div class="card"><div class="card-header bg-white fw-semibold">Por programa de estudios</div><table class="table table-sm mb-0"><thead><tr><th>Programa</th><th>Postulantes</th><th>Admitidos</th><th>M</th><th>F</th></tr></thead><tbody>
@foreach($byProgram as $r)<tr><td>{{ $r->name }}</td><td>{{ $r->total }}</td><td>{{ $r->admitidos }}</td><td>{{ $r->hombres }}</td><td>{{ $r->mujeres }}</td></tr>@endforeach
<tr class="fw-bold"><td>Total</td><td>{{ $byProgram->sum('total') }}</td><td>{{ $byProgram->sum('admitidos') }}</td><td>{{ $byProgram->sum('hombres') }}</td><td>{{ $byProgram->sum('mujeres') }}</td></tr></tbody></table></div></div>
<div class="col-lg-5"><div class="card"><div class="card-header bg-white fw-semibold">Por modalidad y estado</div><table class="table table-sm mb-0"><thead><tr><th>Modalidad</th><th>Estado</th><th>N°</th></tr></thead><tbody>
@foreach($byType as $r)<tr><td>{{ $types[$r->type] ?? $r->type }}</td><td>{{ $r->status }}</td><td>{{ $r->n }}</td></tr>@endforeach</tbody></table></div></div></div>
@endsection
