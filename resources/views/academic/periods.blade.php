@extends('layouts.app')
@section('title', 'Periodos académicos')
@section('content')
<div class="card mb-3"><div class="card-body"><form method="post" action="{{ route('periods.store') }}" class="row g-2 align-items-end">@csrf
<div class="col-md-2"><label class="form-label small">Código</label><input name="code" class="form-control form-control-sm" placeholder="2027-I" required></div>
<div class="col-md-2"><label class="form-label small">Inicio</label><input type="date" name="starts_on" class="form-control form-control-sm" required></div>
<div class="col-md-2"><label class="form-label small">Fin</label><input type="date" name="ends_on" class="form-control form-control-sm" required></div>
<div class="col-md-2"><label class="form-label small">Matrícula desde</label><input type="date" name="enrollment_starts_on" class="form-control form-control-sm"></div>
<div class="col-md-2"><label class="form-label small">Matrícula hasta</label><input type="date" name="enrollment_ends_on" class="form-control form-control-sm"></div>
<div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Crear periodo</button></div></form></div></div>
<div class="card"><table class="table table-sm align-middle mb-0"><thead><tr><th>Periodo</th><th>Fechas</th><th>Matrícula</th><th>Grupos</th><th>UD sin cerrar</th><th>Estado</th><th></th></tr></thead><tbody>
@foreach($periods as $p)<tr><td class="fw-semibold">{{ $p->code }}</td><td>{{ $p->starts_on->format('d/m/Y') }} – {{ $p->ends_on->format('d/m/Y') }}</td>
<td>{{ $p->enrollment_starts_on?->format('d/m') }} – {{ $p->enrollment_ends_on?->format('d/m') }}</td><td>{{ $p->groups_count }}</td><td>{{ $p->open_sections }}</td>
<td><span class="badge text-bg-{{ ['abierto'=>'success','cerrado'=>'secondary'][$p->status] ?? 'info' }}">{{ $p->status }}</span></td>
<td class="text-end text-nowrap">@if($p->status!=='abierto')<form class="d-inline" method="post" action="{{ route('periods.open', $p) }}" data-confirm="¿Abrir el periodo {{ $p->code }}?">@csrf<button class="btn btn-sm btn-outline-success">Aperturar</button></form>@endif
@if($p->status==='abierto')<form class="d-inline" method="post" action="{{ route('periods.close', $p) }}" data-confirm="¿Cerrar el periodo {{ $p->code }}? Se bloquearán notas y matrículas.">@csrf<button class="btn btn-sm btn-outline-danger">Cerrar</button></form>
<form class="d-inline" method="post" action="{{ route('periods.close', $p) }}" data-confirm="Forzar cierre aunque existan UD sin cerrar?">@csrf<input type="hidden" name="force" value="1"><button class="btn btn-sm btn-link text-danger">forzar</button></form>@endif</td></tr>@endforeach
</tbody></table></div>
@endsection
