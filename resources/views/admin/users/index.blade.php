@extends('layouts.app')
@section('title', 'Usuarios')
@section('content')
<div class="card"><div class="card-body">
<form class="row g-2 mb-3"><div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Nombre, correo o DNI"></div>
<div class="col-md-3"><select name="role" class="form-select form-select-sm" data-autosubmit><option value="">Rol: todos</option>@foreach($roles as $r)<option value="{{ $r->id }}" @selected(request('role')==$r->id)>{{ $r->name }}</option>@endforeach</select></div>
<div class="col text-end"><a class="btn btn-sm btn-primary" href="{{ route('users.create') }}"><i class="bi bi-plus-lg"></i> Nuevo usuario</a></div></form>
<div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Nombre</th><th>Correo</th><th>Roles</th><th>Estado</th><th>Último acceso</th><th></th></tr></thead><tbody>
@foreach($users as $u)<tr><td>{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ $u->roles->pluck('name')->join(', ') }}</td>
<td>@if(!$u->active)<span class="badge text-bg-secondary">Baja</span>@elseif($u->isLocked())<span class="badge text-bg-warning">Bloqueado</span>@else<span class="badge text-bg-success">Activo</span>@endif</td>
<td class="small">{{ $u->last_login_at?->format('d/m/Y H:i') }} <span class="text-muted">{{ $u->last_login_ip }}</span></td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('users.edit', $u->id) }}"><i class="bi bi-pencil"></i></a>
<form class="d-inline" method="post" action="{{ route('users.reset', $u->id) }}" data-confirm="¿Restablecer contraseña de {{ $u->email }}?">@csrf<button class="btn btn-sm btn-outline-warning" title="Restablecer contraseña"><i class="bi bi-key"></i></button></form></td></tr>@endforeach
</tbody></table></div>{{ $users->links() }}</div></div>
@endsection
