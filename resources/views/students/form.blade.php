@extends('layouts.app')
@section('title', 'Editar estudiante')
@section('content')
<div class="card"><div class="card-body"><form method="post" action="{{ route('students.update', $s) }}">@csrf @method('PUT')<div class="row g-3">
<div class="col-md-6"><label class="form-label">Programa</label><select name="program_id" class="form-select">@foreach($programs as $p)<option value="{{ $p->id }}" @selected(old('program_id',$s->program_id)==$p->id)>{{ $p->name }}</option>@endforeach</select></div>
<div class="col-md-6"><label class="form-label">Plan de estudios</label><select name="study_plan_id" class="form-select"><option value="">—</option>@foreach($plans as $p)<option value="{{ $p->id }}" @selected(old('study_plan_id',$s->study_plan_id)==$p->id)>{{ $p->program->code }} · {{ $p->name }}</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">DNI</label><input name="dni" class="form-control" value="{{ old('dni',$s->dni) }}"></div>
<div class="col-md-5"><label class="form-label">Apellidos</label><input name="last_name" class="form-control" value="{{ old('last_name',$s->last_name) }}"></div>
<div class="col-md-4"><label class="form-label">Nombres</label><input name="first_name" class="form-control" value="{{ old('first_name',$s->first_name) }}"></div>
<div class="col-md-2"><label class="form-label">Sexo</label><select name="sex" class="form-select"><option value=""></option>@foreach(['M','F'] as $x)<option @selected(old('sex',$s->sex)==$x)>{{ $x }}</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">Nacimiento</label><input type="date" name="birth_date" class="form-control" value="{{ old('birth_date',$s->birth_date?->format('Y-m-d')) }}"></div>
<div class="col-md-4"><label class="form-label">Correo</label><input name="email" type="email" class="form-control" value="{{ old('email',$s->email) }}"></div>
<div class="col-md-3"><label class="form-label">Celular</label><input name="phone" class="form-control" value="{{ old('phone',$s->phone) }}"></div>
<div class="col-md-6"><label class="form-label">Dirección</label><input name="address" class="form-control" value="{{ old('address',$s->address) }}"></div>
<div class="col-md-2"><label class="form-label">Ubigeo</label><input name="ubigeo" class="form-control" value="{{ old('ubigeo',$s->ubigeo) }}"></div>
<div class="col-md-4"><label class="form-label">Estado</label><select name="status" class="form-select">@foreach(['activo','retirado','egresado','licencia'] as $x)<option @selected(old('status',$s->status)==$x)>{{ $x }}</option>@endforeach</select></div>
</div><div class="mt-3"><button class="btn btn-primary">Guardar</button> <a class="btn btn-light" href="{{ route('students.show',$s) }}">Cancelar</a></div></form></div></div>
@endsection
