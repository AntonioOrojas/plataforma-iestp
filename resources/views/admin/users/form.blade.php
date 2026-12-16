@extends('layouts.app')
@section('title', $user->exists ? 'Editar usuario' : 'Nuevo usuario')
@section('content')
<div class="card"><div class="card-body">
<form method="post" action="{{ $user->exists ? route('users.update', $user->id) : route('users.store') }}">@csrf @if($user->exists) @method('PUT') @endif
<div class="row g-3">
<div class="col-md-6"><label class="form-label">Nombre completo *</label><input name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
<div class="col-md-3"><label class="form-label">DNI</label><input name="dni" class="form-control" value="{{ old('dni', $user->dni) }}"></div>
<div class="col-md-3"><label class="form-label">Celular</label><input name="phone" class="form-control" value="{{ old('phone', $user->phone) }}"></div>
<div class="col-md-6"><label class="form-label">Correo (usuario) *</label><input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required></div>
<div class="col-md-6"><div class="form-check mt-4"><input type="hidden" name="active" value="0"><input class="form-check-input" type="checkbox" name="active" value="1" id="act" @checked(old('active', $user->active))><label for="act" class="form-check-label">Cuenta activa (desmarcar = baja inmediata)</label></div></div>
<div class="col-12"><label class="form-label">Roles *</label><div class="row">
@php($sel = old('roles', $user->exists ? $user->roles->pluck('id')->all() : []))
@foreach($roles as $r)<div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="roles[]" value="{{ $r->id }}" id="r{{ $r->id }}" @checked(in_array($r->id, $sel))><label class="form-check-label" for="r{{ $r->id }}">{{ $r->name }}</label></div></div>@endforeach
</div></div></div>
<div class="mt-4"><button class="btn btn-primary">Guardar</button> <a class="btn btn-light" href="{{ route('users.index') }}">Cancelar</a></div>
</form></div></div>
@endsection
