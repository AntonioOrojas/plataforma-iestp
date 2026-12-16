@extends('layouts.app')
@section('title', $role->exists ? 'Editar rol' : 'Nuevo rol')
@section('content')
<div class="card"><div class="card-body">
<form method="post" action="{{ $role->exists ? route('roles.update', $role->id) : route('roles.store') }}">@csrf @if($role->exists) @method('PUT') @endif
<div class="row g-3 mb-3"><div class="col-md-5"><label class="form-label">Nombre *</label><input name="name" class="form-control" value="{{ old('name', $role->name) }}" required></div>
<div class="col-md-7"><label class="form-label">Descripción</label><input name="description" class="form-control" value="{{ old('description', $role->description) }}"></div></div>
<p class="small text-muted">Los permisos determinan el menú que verá el usuario. Solo puede otorgar permisos que usted posee.</p>
@php($sel = old('permissions', $role->exists ? $role->permissions->pluck('id')->all() : []))
<div class="row g-3">@foreach($permissions as $module => $perms)<div class="col-md-4"><div class="border rounded p-2 h-100"><div class="fw-semibold text-uppercase small mb-1">{{ $module }}</div>
@foreach($perms as $p)<div class="form-check"><input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $p->id }}" id="p{{ $p->id }}" @checked(in_array($p->id, $sel))><label class="form-check-label small" for="p{{ $p->id }}">{{ $p->name }}</label></div>@endforeach
</div></div>@endforeach</div>
<div class="mt-4"><button class="btn btn-primary">Guardar</button> <a class="btn btn-light" href="{{ route('roles.index') }}">Cancelar</a></div></form></div></div>
@endsection
