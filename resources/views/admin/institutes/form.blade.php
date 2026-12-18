@extends('layouts.app')
@section('title', $inst->exists ? 'Personalizar '.$inst->name : 'Nueva institución')
@section('content')
@php
  $hex = fn ($v, $d) => is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? $v : $d;
  $p = $hex(old('brand_primary'), $inst->exists ? $inst->brandPrimary() : config('branding.primary'));
  $s = $hex(old('brand_secondary'), $inst->exists ? $inst->brandSecondary() : config('branding.secondary'));
@endphp
<form method="post" enctype="multipart/form-data" action="{{ $inst->exists ? route('institutes.update', $inst) : route('institutes.store') }}">@csrf @if($inst->exists) @method('PUT') @endif
<div class="row g-3">
<div class="col-lg-7">
  <div class="card"><div class="card-header bg-white fw-semibold">Datos de la institución</div><div class="card-body row g-2">
    <div class="col-md-8"><label class="form-label" for="name">Nombre *</label><input id="name" name="name" class="form-control" value="{{ old('name', $inst->name) }}" required maxlength="255" placeholder="IESTP …"></div>
    <div class="col-md-4"><label class="form-label" for="code">Código corto *</label><input id="code" name="code" class="form-control text-uppercase" value="{{ old('code', $inst->code) }}" required maxlength="20" pattern="[A-Za-z0-9_\-]{2,20}"><div class="form-text">Se usa en el enlace de acceso.</div></div>
    <div class="col-md-4"><label class="form-label" for="modular_code">Código modular</label><input id="modular_code" name="modular_code" class="form-control" value="{{ old('modular_code', $inst->modular_code) }}" maxlength="20"></div>
    <div class="col-md-4"><label class="form-label" for="ruc">RUC</label><input id="ruc" name="ruc" class="form-control" value="{{ old('ruc', $inst->ruc) }}" inputmode="numeric" maxlength="11"></div>
    <div class="col-md-4"><label class="form-label" for="phone">Teléfono</label><input id="phone" name="phone" class="form-control" value="{{ old('phone', $inst->phone) }}" maxlength="30"></div>
    <div class="col-md-6"><label class="form-label" for="province">Provincia</label><input id="province" name="province" class="form-control" value="{{ old('province', $inst->province) }}"></div>
    <div class="col-md-6"><label class="form-label" for="district">Distrito</label><input id="district" name="district" class="form-control" value="{{ old('district', $inst->district) }}"></div>
    <div class="col-12"><label class="form-label" for="address">Dirección</label><input id="address" name="address" class="form-control" value="{{ old('address', $inst->address) }}"></div>
    <div class="col-md-6"><label class="form-label" for="website">Página web</label><input id="website" type="url" name="website" class="form-control" value="{{ old('website', $inst->website) }}" placeholder="https://"></div>
    <div class="col-md-6"><label class="form-label" for="email">Correo institucional</label><input id="email" type="email" name="email" class="form-control" value="{{ old('email', $inst->email) }}"></div>
    <div class="col-12"><input type="hidden" name="active" value="0"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="active" name="active" value="1" @checked(old('active', $inst->active))><label class="form-check-label" for="active">Institución activa (sus usuarios pueden ingresar)</label></div></div>
  </div></div>

  @unless($inst->exists)
  <div class="card mt-3"><div class="card-header bg-white fw-semibold">Administrador maestro inicial</div><div class="card-body row g-2">
    <div class="col-md-6"><label class="form-label" for="admin_name">Nombre completo *</label><input id="admin_name" name="admin_name" class="form-control" value="{{ old('admin_name') }}" required></div>
    <div class="col-md-6"><label class="form-label" for="admin_email">Correo *</label><input id="admin_email" type="email" name="admin_email" class="form-control" value="{{ old('admin_email') }}" required></div>
    <div class="col-12 form-text">Se genera una contraseña temporal aleatoria que se muestra una sola vez; el sistema obliga a cambiarla en el primer ingreso. Este administrador gestiona usuarios, roles y configuración de su institución.</div>
  </div></div>
  @endunless
</div>

<div class="col-lg-5">
  <div class="card"><div class="card-header bg-white fw-semibold">Marca de la institución</div><div class="card-body row g-2">
    <div class="col-6"><label class="form-label" for="brand_primary">Color principal</label><input id="brand_primary" type="color" name="brand_primary" class="form-control form-control-color w-100" value="{{ $p }}" data-brand="primary"></div>
    <div class="col-6"><label class="form-label" for="brand_secondary">Color secundario</label><input id="brand_secondary" type="color" name="brand_secondary" class="form-control form-control-color w-100" value="{{ $s }}" data-brand="secondary"></div>
    <div class="col-12"><label class="form-label" for="logo">Logo (PNG, JPG o WebP, máx. 1 MB)</label><input id="logo" type="file" name="logo" class="form-control" accept="image/png,image/jpeg,image/webp" data-brand="logo">
      @if($inst->logoUrl())<div class="form-check mt-1"><input type="hidden" name="remove_logo" value="0"><input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="remove_logo"><label class="form-check-label small" for="remove_logo">Quitar logo actual</label></div>@endif</div>
    <div class="col-12"><label class="form-label" for="brand_welcome">Mensaje de bienvenida (pantalla de acceso)</label><textarea id="brand_welcome" name="brand_welcome" class="form-control" rows="2" maxlength="300" data-brand="welcome">{{ old('brand_welcome', $inst->brandWelcome()) }}</textarea></div>
    <div class="col-12"><div class="form-label">Vista previa del acceso</div>
      <div class="brand-preview" data-brand-preview style="--p:{{ $p }};--s:{{ $s }}">
        <div class="brand-preview-logo">@if($inst->logoUrl())<img src="{{ $inst->logoUrl() }}" alt="" data-brand-preview-logo>@else<img alt="" data-brand-preview-logo hidden><i class="bi bi-mortarboard-fill fs-3" data-brand-preview-icon></i>@endif</div>
        <div class="fw-semibold" data-brand-preview-name>{{ old('name', $inst->name) ?: 'Nombre de la institución' }}</div>
        <div class="small opacity-75" data-brand-preview-welcome>{{ old('brand_welcome', $inst->brandWelcome()) }}</div>
        <div class="brand-preview-card"><span class="brand-preview-btn">Ingresar</span></div>
      </div></div>
  </div></div>
</div>
</div>
<div class="mt-3 d-flex gap-2"><button class="btn btn-primary">{{ $inst->exists ? 'Guardar cambios' : 'Crear institución' }}</button><a class="btn btn-light" href="{{ route('institutes.index') }}">Cancelar</a></div>
</form>
@endsection
