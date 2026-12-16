@extends('layouts.app')
@section('title', 'Reportes y estadísticas de matrícula')
@section('content')
<form class="row g-2 mb-3"><div class="col-md-2"><select name="period" class="form-select form-select-sm" data-autosubmit>@foreach($periods as $p)<option value="{{ $p->id }}" @selected($p->id==$periodId)>{{ $p->code }}</option>@endforeach</select></div>
<div class="col">@can('matricula.importar')<a class="btn btn-sm btn-success" href="{{ route('registra.export', ['period'=>$periodId,'type'=>'matricula']) }}"><i class="bi bi-file-earmark-excel"></i> Nómina formato REGISTRA</a>
<a class="btn btn-sm btn-success" href="{{ route('registra.export', ['period'=>$periodId,'type'=>'notas']) }}"><i class="bi bi-file-earmark-excel"></i> Notas formato REGISTRA</a>@endcan</div></form>
<div class="row g-3"><div class="col-lg-8"><div class="card"><div class="card-header bg-white fw-semibold">Matriculados por programa y periodo académico</div><table class="table table-sm mb-0"><thead><tr><th>Programa</th><th>Per.</th><th>Matriculados</th><th>M</th><th>F</th><th>Retiro total</th></tr></thead><tbody>
@foreach($byProgram as $r)<tr><td>{{ $r->programa }}</td><td>{{ \App\Services\RegistraService::romanOf($r->semester) }}</td><td>{{ $r->matriculados }}</td><td>{{ $r->m }}</td><td>{{ $r->f }}</td><td>{{ $r->retirados }}</td></tr>@endforeach
<tr class="fw-bold"><td colspan="2">Total</td><td>{{ $byProgram->sum('matriculados') }}</td><td>{{ $byProgram->sum('m') }}</td><td>{{ $byProgram->sum('f') }}</td><td>{{ $byProgram->sum('retirados') }}</td></tr></tbody></table></div></div>
<div class="col-lg-4"><div class="card mb-3"><div class="card-header bg-white fw-semibold">Por tipo / origen</div><table class="table table-sm mb-0">@foreach($byType as $r)<tr><td>{{ $r->type }}</td><td>{{ $r->source }}</td><td>{{ $r->n }}</td></tr>@endforeach</table></div>
<div class="card"><div class="card-header bg-white fw-semibold">Retiros de UD</div><table class="table table-sm mb-0">@forelse($withdrawals as $t=>$n)<tr><td>{{ $t }}</td><td>{{ $n }}</td></tr>@empty<tr><td class="text-muted">Sin retiros</td></tr>@endforelse</table></div></div></div>
@endsection
