@extends('layouts.app')
@section('title', 'Auditoría')
@section('content')
<ul class="nav nav-tabs mb-3"><li class="nav-item"><a @class(['nav-link','active'=>$tab==='accesos']) href="?tab=accesos">Accesos y tiempo de actividad</a></li>
<li class="nav-item"><a @class(['nav-link','active'=>$tab==='acciones']) href="?tab=acciones">Registro de acciones</a></li></ul>
<form class="row g-2 mb-3"><input type="hidden" name="tab" value="{{ $tab }}">
<div class="col-auto"><input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control form-control-sm"></div>
<div class="col-auto"><input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control form-control-sm"></div>
<div class="col-md-3"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ $tab==='acciones' ? 'Entidad o acción' : 'Correo' }}"></div>
<div class="col-auto"><button class="btn btn-sm btn-primary">Filtrar</button></div></form>
<div class="card"><div class="table-responsive"><table class="table table-sm mb-0 small">
@if($tab === 'acciones')
<thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Entidad</th><th>Cambios</th><th>IP</th></tr></thead><tbody>
@foreach($rows as $r)<tr><td class="text-nowrap">{{ $r->created_at->format('d/m/Y H:i:s') }}</td><td>{{ $r->user?->email ?? 'sistema' }}</td><td><span class="badge text-bg-secondary">{{ $r->action }}</span></td>
<td>{{ class_basename($r->auditable_type) }} #{{ $r->auditable_id }}</td><td><code class="small">{{ \Illuminate\Support\Str::limit(json_encode($r->new_values ?: $r->old_values, JSON_UNESCAPED_UNICODE), 160) }}</code></td><td>{{ $r->ip }}</td></tr>@endforeach
@else
<thead><tr><th>Fecha</th><th>Usuario</th><th>Evento</th><th>Canal</th><th>IP</th><th>Duración sesión</th><th>Navegador</th></tr></thead><tbody>
@foreach($rows as $r)<tr @class(['table-danger'=>$r->event==='failed'])><td class="text-nowrap">{{ $r->created_at->format('d/m/Y H:i:s') }}</td><td>{{ $r->email }}</td><td>{{ $r->event }}</td><td>{{ $r->channel }}</td><td>{{ $r->ip }}</td>
<td>@if($r->logged_in_at){{ $r->logged_in_at->diffForHumans($r->logged_out_at ?? $r->last_activity_at, true) }}@endif</td><td class="text-truncate" style="max-width:220px">{{ $r->user_agent }}</td></tr>@endforeach
@endif
</tbody></table></div></div>{{ $rows->links() }}
@endsection
