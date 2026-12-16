<div class="row g-3 mb-3">
<div class="col-md-4"><div class="card stat"><div class="card-body"><div class="num">S/ {{ number_format($total_debt,2) }}</div><div class="small text-muted">Deuda pendiente</div></div></div></div>
<div class="col-md-4"><div class="card stat"><div class="card-body"><div class="num text-danger">S/ {{ number_format($overdue,2) }}</div><div class="small text-muted">Vencida</div></div></div></div>
<div class="col-md-4"><div class="card stat"><div class="card-body"><div class="num text-success">S/ {{ number_format($total_paid,2) }}</div><div class="small text-muted">Total pagado</div></div></div></div></div>
<div class="row g-3"><div class="col-lg-6"><div class="card"><div class="card-header bg-white fw-semibold">Cronograma y deudas</div><table class="table table-sm mb-0"><thead><tr><th>Concepto</th><th>Vence</th><th>Monto</th><th>Saldo</th><th>Estado</th></tr></thead><tbody>
@forelse($debts as $d)<tr @class(['table-danger'=>in_array($d->status,['pendiente','parcial']) && $d->due_on?->isPast()])><td>{{ $d->description }}</td><td>{{ $d->due_on?->format('d/m/Y') }}</td><td>{{ number_format($d->amount,2) }}</td><td>{{ number_format($d->balance,2) }}</td><td>{{ $d->status }}</td></tr>
@empty<tr><td colspan="5" class="text-muted text-center">Sin deudas.</td></tr>@endforelse</tbody></table></div></div>
<div class="col-lg-6"><div class="card"><div class="card-header bg-white fw-semibold">Pagos realizados</div><table class="table table-sm mb-0"><thead><tr><th>Documento</th><th>Fecha</th><th>Total</th><th>Estado</th></tr></thead><tbody>
@forelse($documents as $doc)<tr><td><a target="_blank" href="{{ route('treasury.pdf', $doc) }}">{{ $doc->series }}-{{ str_pad($doc->number,6,'0',STR_PAD_LEFT) }}</a></td><td>{{ $doc->issued_on->format('d/m/Y') }}</td><td>{{ number_format($doc->total,2) }}</td><td>{{ $doc->status }}</td></tr>
@empty<tr><td colspan="4" class="text-muted text-center">Sin pagos.</td></tr>@endforelse</tbody></table></div></div></div>
