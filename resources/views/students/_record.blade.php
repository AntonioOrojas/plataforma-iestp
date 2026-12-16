{{-- Récord de notas + avance curricular (compartido por admin y portal del estudiante) --}}
<div class="row g-3">
<div class="col-lg-7"><div class="card h-100"><div class="card-header bg-white fw-semibold d-flex justify-content-between">Récord de notas <span>Promedio ponderado: <b>{{ $avg ?? '—' }}</b></span></div>
<div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Periodo</th><th>Código</th><th>Unidad didáctica</th><th>Cr.</th><th>Nota</th><th>Condición</th></tr></thead><tbody>
@forelse($record as $period => $units)@foreach($units as $eu)<tr>
<td>{{ $period }}</td><td>{{ $eu->courseSection->unit->code }}</td><td>{{ $eu->courseSection->unit->name }}</td><td>{{ $eu->courseSection->unit->credits }}</td>
<td @class(['grade-ok'=>$eu->approved===true,'grade-fail'=>$eu->approved===false])>{{ $eu->status==='retirado' ? 'RET' : ($eu->final_grade !== null ? (int)$eu->final_grade : '—') }}</td>
<td class="small">{{ $eu->status==='retirado' ? 'Retiro '.$eu->withdrawal_type : ($eu->approved===null ? 'En curso' : ($eu->approved ? 'Aprobado' : 'Desaprobado')) }}</td></tr>@endforeach
@empty<tr><td colspan="6" class="text-muted text-center">Sin registros.</td></tr>@endforelse</tbody></table></div></div></div>
<div class="col-lg-5"><div class="card h-100"><div class="card-header bg-white fw-semibold">Avance curricular</div><div class="card-body">
<div class="progress mb-2" role="progressbar" aria-valuenow="{{ $progress['percent'] }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width: {{ $progress['percent'] }}%">{{ $progress['percent'] }}%</div></div>
<div class="small text-muted mb-2">{{ $progress['approved_credits'] }} de {{ $progress['total_credits'] }} créditos aprobados</div>
<table class="table table-sm small mb-0">@foreach($progress['units']->groupBy('semester') as $sem => $us)<tr class="table-light"><th colspan="3">Periodo académico {{ \App\Services\RegistraService::romanOf($sem) }}</th></tr>
@foreach($us as $u)<tr><td>{{ $u->name }}</td><td>{{ $u->credits }} cr</td><td><span class="badge text-bg-{{ ['aprobado'=>'success','desaprobado'=>'danger','en_curso'=>'info'][$u->state] ?? 'light' }}">{{ str_replace('_',' ',$u->state) }}</span></td></tr>@endforeach @endforeach</table>
</div></div></div></div>
