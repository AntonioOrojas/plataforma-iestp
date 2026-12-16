@extends('layouts.app')
@section('title', 'Reportes de tesorería')
@section('content')
<form class="row g-2 mb-3"><div class="col-auto"><select name="mode" class="form-select form-select-sm" data-autosubmit>@foreach(['diario'=>'Diario','semanal'=>'Semanal','rango'=>'Rango'] as $k=>$v)<option value="{{ $k }}" @selected($mode===$k)>{{ $v }}</option>@endforeach</select></div>
<div class="col-auto"><input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control form-control-sm"></div><div class="col-auto"><input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control form-control-sm"></div>
<div class="col-auto"><button class="btn btn-sm btn-primary">Ver</button> <button class="btn btn-sm btn-success" name="export" value="xlsx"><i class="bi bi-file-earmark-excel"></i> Excel</button></div></form>
<div class="row g-3 mb-3"><div class="col-md-4"><div class="card stat"><div class="card-body"><div class="num">S/ {{ number_format($byDay->sum('total'),2) }}</div><div class="small text-muted">Recaudado ({{ $byDay->sum('n') }} documentos)</div></div></div></div>
<div class="col-md-8"><div class="card"><div class="card-body small">@foreach($byMethod as $m=>$t)<span class="me-3">{{ $m }}: <b>S/ {{ number_format($t,2) }}</b></span>@endforeach · Anulados: {{ $list->where('status','anulado')->count() }}</div></div></div></div>
<div class="row g-3"><div class="col-lg-6"><div class="card"><div class="card-header bg-white fw-semibold">Por ítem / concepto</div><table class="table table-sm mb-0">@foreach($byConcept as $c)<tr><td>{{ $c->code }}</td><td>{{ $c->name }}</td><td>{{ $c->qty }}</td><td class="text-end">{{ number_format($c->total,2) }}</td></tr>@endforeach</table></div></div>
<div class="col-lg-6"><div class="card"><div class="card-header bg-white fw-semibold">Por día</div><table class="table table-sm mb-0">@foreach($byDay as $d)<tr><td>{{ \Carbon\Carbon::parse($d->issued_on)->format('d/m/Y') }}</td><td>{{ $d->n }} doc.</td><td class="text-end">{{ number_format($d->total,2) }}</td></tr>@endforeach</table></div></div></div>
@endsection
