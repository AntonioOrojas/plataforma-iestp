@extends('layouts.app')
@section('title', 'Soporte y reclamos')
@section('content')
<div class="row g-3"><div class="col-lg-4"><div class="card"><div class="card-header bg-white fw-semibold">Nueva consulta / incidencia / reclamo</div><div class="card-body"><form method="post" action="{{ route('support.store') }}">@csrf
<select name="category" class="form-select form-select-sm mb-2"><option value="consulta">Consulta / duda</option><option value="incidencia">Incidencia técnica</option><option value="reclamo">Reclamo</option></select>
<select name="priority" class="form-select form-select-sm mb-2"><option value="media">Prioridad media</option><option value="baja">Baja</option><option value="alta">Alta</option><option value="critica">Crítica (servicio caído)</option></select>
<input name="subject" class="form-control form-control-sm mb-2" placeholder="Asunto" required><textarea name="description" class="form-control form-control-sm mb-2" rows="5" placeholder="Describa el problema, pasos y pantalla" required></textarea><button class="btn btn-sm btn-primary">Enviar</button></form>
<p class="small text-muted mt-2 mb-0">Soporte 24x7. Tiempo máximo de coordinación ante incidentes: 24 horas.</p></div></div></div>
<div class="col-lg-8"><div class="card"><table class="table table-sm align-middle mb-0"><thead><tr><th>Ticket</th><th>Fecha</th>@if($agent)<th>Usuario</th>@endif<th>Tipo</th><th>Asunto</th><th>Prioridad</th><th>Estado</th></tr></thead><tbody>
@forelse($rows as $t)<tr><td><a href="{{ route('support.show', $t) }}">{{ $t->code }}</a></td><td>{{ $t->created_at->format('d/m H:i') }}</td>@if($agent)<td class="small">{{ $t->user->name }}</td>@endif<td>{{ $t->category }}</td><td>{{ $t->subject }}</td><td>{{ $t->priority }}</td><td><span class="badge text-bg-info">{{ $t->status }}</span></td></tr>
@empty<tr><td colspan="7" class="text-muted text-center">Sin tickets.</td></tr>@endforelse</tbody></table></div>{{ $rows->links() }}</div></div>
@endsection
