@extends('layouts.app')
@section('title', $adm->exists ? 'Editar inscripción' : 'Nueva inscripción')
@section('content')
<div class="card"><div class="card-body">
<form method="post" action="{{ $adm->exists ? route('admissions.update', $adm) : route('admissions.store') }}">@csrf @if($adm->exists) @method('PUT') @endif
<div class="row g-3">
<div class="col-md-3"><label class="form-label">Periodo *</label><select name="academic_period_id" class="form-select" required>@foreach($periods as $p)<option value="{{ $p->id }}" @selected(old('academic_period_id',$adm->academic_period_id)==$p->id)>{{ $p->code }}</option>@endforeach</select></div>
<div class="col-md-5"><label class="form-label">Programa de estudios *</label><select name="program_id" class="form-select" required><option value="">—</option>@foreach($programs as $p)<option value="{{ $p->id }}" @selected(old('program_id',$adm->program_id)==$p->id)>{{ $p->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Modalidad *</label><select name="type" class="form-select" required>@foreach($types as $k=>$v)<option value="{{ $k }}" @selected(old('type',$adm->type)==$k)>{{ $v }}</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">DNI *</label><input name="dni" class="form-control" value="{{ old('dni',$adm->dni) }}" required></div>
<div class="col-md-5"><label class="form-label">Apellidos *</label><input name="last_name" class="form-control" value="{{ old('last_name',$adm->last_name) }}" required></div>
<div class="col-md-4"><label class="form-label">Nombres *</label><input name="first_name" class="form-control" value="{{ old('first_name',$adm->first_name) }}" required></div>
<div class="col-md-2"><label class="form-label">Sexo</label><select name="sex" class="form-select"><option value=""></option><option value="M" @selected(old('sex',$adm->sex)=='M')>M</option><option value="F" @selected(old('sex',$adm->sex)=='F')>F</option></select></div>
<div class="col-md-3"><label class="form-label">Fecha de nacimiento</label><input type="date" name="birth_date" class="form-control" value="{{ old('birth_date',$adm->birth_date?->format('Y-m-d')) }}"></div>
<div class="col-md-4"><label class="form-label">Correo</label><input type="email" name="email" class="form-control" value="{{ old('email',$adm->email) }}"></div>
<div class="col-md-3"><label class="form-label">Celular</label><input name="phone" class="form-control" value="{{ old('phone',$adm->phone) }}"></div>
<div class="col-md-6"><label class="form-label">Dirección</label><input name="address" class="form-control" value="{{ old('address',$adm->address) }}"></div>
<div class="col-md-6"><label class="form-label">I.E. de procedencia</label><input name="school_origin" class="form-control" value="{{ old('school_origin',$adm->school_origin) }}"></div>
<div class="col-md-6"><label class="form-label">Institución de origen (traslado externo)</label><input name="origin_institution" class="form-control" value="{{ old('origin_institution',$adm->origin_institution) }}"></div>
<div class="col-md-2"><label class="form-label">Puntaje</label><input type="number" step="0.01" name="score" class="form-control" value="{{ old('score',$adm->score) }}"></div>
<div class="col-md-4"><label class="form-label">Estado *</label><select name="status" class="form-select">@foreach(['inscrito','admitido','no_admitido','anulado'] as $s)<option value="{{ $s }}" @selected(old('status',$adm->status ?? 'inscrito')==$s)>{{ $s }}</option>@endforeach</select></div>
<div class="col-12"><label class="form-label">Observaciones</label><textarea name="observations" class="form-control" rows="2">{{ old('observations',$adm->observations) }}</textarea></div>
</div><div class="mt-3"><button class="btn btn-primary">Guardar</button> <a class="btn btn-light" href="{{ route('admissions.index') }}">Cancelar</a></div></form></div></div>
@endsection
