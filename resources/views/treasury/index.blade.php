@extends('layouts.app')
@section('title', 'Caja y deudas')
@section('content')
@if(session('print'))<div class="alert alert-info"><a target="_blank" href="{{ route('treasury.pdf', session('print')) }}">Imprimir comprobante</a></div>@endif
<div class="row g-3"><div class="col-lg-5">
<div class="card mb-3"><div class="card-body"><form class="d-flex gap-2"><input name="q" class="form-control" placeholder="Código o DNI del estudiante" value="{{ request('q') }}"><button class="btn btn-primary">Estado de cuenta</button></form>
@if($notFound)<div class="text-danger small mt-1">Estudiante no encontrado.</div>@endif</div></div>
<div class="card mb-3"><div class="card-header bg-white fw-semibold">Cobro a público externo</div><div class="card-body">@include('treasury._issue')</div></div>
<div class="card"><div class="card-header bg-white fw-semibold">Mayores deudas vencidas</div><ul class="list-group list-group-flush small">
@forelse($debtors as $d)<li class="list-group-item d-flex justify-content-between"><a href="{{ route('treasury.student', $d) }}">{{ $d->code }} · {{ $d->full_name }}</a><span class="text-danger">S/ {{ number_format($d->overdue,2) }}</span></li>@empty<li class="list-group-item text-muted">Sin deudas vencidas.</li>@endforelse</ul></div>
</div><div class="col-lg-7"><div class="card"><div class="card-header bg-white fw-semibold">Últimos documentos emitidos</div><div class="table-responsive"><table class="table table-sm mb-0 align-middle">
<thead><tr><th>Documento</th><th>Fecha</th><th>Pagador</th><th>Total</th><th>Estado</th><th></th></tr></thead><tbody>
@foreach($docs as $d)<tr @class(['text-muted text-decoration-line-through'=>$d->status==='anulado'])><td><a target="_blank" href="{{ route('treasury.pdf', $d) }}">{{ $d->series }}-{{ str_pad($d->number,6,'0',STR_PAD_LEFT) }}</a></td><td>{{ $d->issued_on->format('d/m/Y') }}</td><td class="small">{{ $d->payer_name }}</td><td>{{ number_format($d->total,2) }}</td><td>{{ $d->status }}</td>
<td>@if($d->status==='emitido')<form method="post" action="{{ route('treasury.void', $d) }}" class="d-flex gap-1" data-confirm="¿Anular el documento? Se revertirán los saldos.">@csrf<input name="reason" class="form-control form-control-sm" placeholder="Motivo" required><button class="btn btn-sm btn-outline-danger">Anular</button></form>@endif</td></tr>@endforeach
</tbody></table></div></div>{{ $docs->links() }}</div></div>
@endsection
