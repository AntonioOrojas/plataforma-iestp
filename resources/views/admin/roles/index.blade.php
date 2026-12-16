@extends('layouts.app')
@section('title', 'Roles y permisos')
@section('content')
<div class="text-end mb-2"><a class="btn btn-sm btn-primary" href="{{ route('roles.create') }}"><i class="bi bi-plus-lg"></i> Nuevo rol</a></div>
<div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Rol</th><th>Tipo</th><th>Usuarios</th><th>Permisos</th><th></th></tr></thead><tbody>
@foreach($roles as $r)<tr><td class="fw-semibold">{{ $r->name }}<div class="small text-muted">{{ $r->description }}</div></td>
<td>{!! $r->is_system ? '<span class="badge text-bg-secondary">Sistema</span>' : '<span class="badge text-bg-info">Propio</span>' !!}</td><td>{{ $r->users_count }}</td>
<td class="small">{{ $r->slug === 'superadmin' ? 'Todos' : $r->permissions->pluck('name')->join(' · ') }}</td>
<td class="text-nowrap">@if(!$r->is_system || auth()->user()->isSuperAdmin())<a class="btn btn-sm btn-outline-primary" href="{{ route('roles.edit', $r->id) }}"><i class="bi bi-pencil"></i></a>
@if(!$r->is_system)<form class="d-inline" method="post" action="{{ route('roles.destroy', $r->id) }}" data-confirm="¿Eliminar rol?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>@endif @endif</td></tr>@endforeach
</tbody></table></div></div>
@endsection
