{{-- Formulario de emisión: deudas del estudiante (si hay) + conceptos libres --}}
<form method="post" action="{{ route('treasury.issue') }}">@csrf
@isset($s)<input type="hidden" name="student_id" value="{{ $s->id }}">@else
<div class="row g-2 mb-2"><div class="col-md-8"><input name="payer_name" class="form-control form-control-sm" placeholder="Nombre del pagador (público externo)"></div><div class="col-md-4"><input name="payer_document" class="form-control form-control-sm" placeholder="DNI/RUC"></div></div>@endisset
<table class="table table-sm align-middle"><thead><tr><th></th><th>Concepto</th><th style="width:110px">Monto S/</th><th style="width:70px">Cant.</th></tr></thead><tbody>
@php($i = 0)
@foreach(($debts ?? collect())->whereIn('status',['pendiente','parcial']) as $d)<tr><td><input type="checkbox" class="form-check-input" name="items[{{ $i }}][selected]" value="1"></td>
<td>{{ $d->description }} <span class="small text-muted">vence {{ $d->due_on?->format('d/m') }}</span><input type="hidden" name="items[{{ $i }}][debt_id]" value="{{ $d->id }}"><input type="hidden" name="items[{{ $i }}][payment_concept_id]" value="{{ $d->payment_concept_id }}"><input type="hidden" name="items[{{ $i }}][description]" value="{{ $d->description }}"></td>
<td><input type="number" step="0.01" name="items[{{ $i }}][amount]" value="{{ $d->balance }}" max="{{ $d->balance }}" class="form-control form-control-sm"></td><td><input type="hidden" name="items[{{ $i }}][quantity]" value="1">1</td></tr>@php($i++)@endforeach
@foreach(range(1,3) as $n)<tr><td><input type="checkbox" class="form-check-input" name="items[{{ $i }}][selected]" value="1"></td>
<td><select name="items[{{ $i }}][payment_concept_id]" class="form-select form-select-sm">@foreach($concepts as $c)<option value="{{ $c->id }}">{{ $c->code }} · {{ $c->name }} (S/ {{ $c->amount }})</option>@endforeach</select><input type="hidden" name="items[{{ $i }}][description]" value="Concepto TUPA"></td>
<td><input type="number" step="0.01" name="items[{{ $i }}][amount]" value="0" class="form-control form-control-sm"></td><td><input type="number" name="items[{{ $i }}][quantity]" value="1" min="1" class="form-control form-control-sm"></td></tr>@php($i++)@endforeach
</tbody></table>
<div class="row g-2"><div class="col-md-4"><select name="payment_method" class="form-select form-select-sm">@foreach(['efectivo','deposito','transferencia','yape','plin','tarjeta'] as $m)<option>{{ $m }}</option>@endforeach</select></div>
<div class="col-md-4"><input name="operation_number" class="form-control form-control-sm" placeholder="N° operación (si aplica)"></div><div class="col-md-4"><button class="btn btn-sm btn-success w-100" data-confirm="¿Emitir documento de pago?">Emitir recibo</button></div></div>
</form>
