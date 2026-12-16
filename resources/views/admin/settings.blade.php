@extends('layouts.app')
@section('title', 'Configuración del IESTP')
@section('content')
<div class="alert alert-info small"><i class="bi bi-link-45deg"></i> Enlace de acceso para publicar en la página web del instituto (TDR 5.1.8):
<code class="user-select-all">{{ route('login.institute', strtolower($inst->code)) }}</code></div>
<form method="post" action="{{ route('settings.update') }}">@csrf @method('PUT')
<div class="row g-3">
<div class="col-lg-6"><div class="card h-100"><div class="card-header bg-white fw-semibold">Datos institucionales</div><div class="card-body row g-2">
<div class="col-12"><label class="form-label">Nombre</label><input name="name" class="form-control" value="{{ old('name', $inst->name) }}" required></div>
<div class="col-6"><label class="form-label">Código modular</label><input name="modular_code" class="form-control" value="{{ old('modular_code', $inst->modular_code) }}"></div>
<div class="col-6"><label class="form-label">Teléfono</label><input name="phone" class="form-control" value="{{ old('phone', $inst->phone) }}"></div>
<div class="col-12"><label class="form-label">Dirección</label><input name="address" class="form-control" value="{{ old('address', $inst->address) }}"></div>
<div class="col-6"><label class="form-label">Página web</label><input name="website" class="form-control" value="{{ old('website', $inst->website) }}"></div>
<div class="col-6"><label class="form-label">Correo</label><input name="email" class="form-control" value="{{ old('email', $inst->email) }}"></div>
<div class="col-12"><div class="alert alert-info small mb-0">Enlace para la página web institucional (TDR 5.1.8): <code>{{ route('login') }}?iestp={{ $inst->code }}</code></div></div>
</div></div></div>
<div class="col-lg-6"><div class="card h-100"><div class="card-header bg-white fw-semibold">Parámetros académicos y de seguridad</div><div class="card-body row g-2">
<div class="col-12"><label class="form-label">Formatos de archivo permitidos en espacios compartidos (TDR 5.1.5)</label><div>
@foreach($allExt as $e)<div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="allowed_extensions[]" value="{{ $e }}" id="e{{ $e }}" @checked(in_array($e, $inst->setting('allowed_extensions')))><label class="form-check-label" for="e{{ $e }}">.{{ $e }}</label></div>@endforeach</div></div>
<div class="col-6"><label class="form-label">Tamaño máx. por archivo (MB)</label><input type="number" name="max_upload_mb" class="form-control" value="{{ $inst->setting('max_upload_mb') }}"></div>
<div class="col-6"><label class="form-label">Nota mínima aprobatoria</label><input type="number" step="0.5" name="passing_grade" class="form-control" value="{{ $inst->setting('passing_grade') }}"></div>
<div class="col-6"><label class="form-label">Formato código estudiante</label><input name="student_code_format" class="form-control" value="{{ $inst->setting('student_code_format') }}"><div class="form-text">{INST} {YEAR} {PROG} {SEQ}</div></div>
<div class="col-3"><label class="form-label">Serie recibos</label><input name="receipt_series" class="form-control" value="{{ $inst->setting('receipt_series') }}"></div>
<div class="col-3"><label class="form-label">% máx. inasist.</label><input type="number" name="max_absence_percent" class="form-control" value="{{ $inst->setting('max_absence_percent') }}"></div>
</div></div></div></div>
<div class="mt-3"><button class="btn btn-primary">Guardar configuración</button></div></form>
@endsection
