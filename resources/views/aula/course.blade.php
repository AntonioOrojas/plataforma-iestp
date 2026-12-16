@extends('layouts.app')
@section('title', 'Aula virtual · '.$cs->unit->name)
@section('content')
<div class="card mb-3"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
<div>{{ $cs->group->program->name }} · {{ \App\Services\RegistraService::romanOf($cs->group->semester) }}-{{ $cs->group->section }} · {{ $cs->period->code }} · Docente: {{ $cs->teacher?->full_name }}</div>
@if($role!=='student')<a class="ms-auto btn btn-sm btn-outline-secondary" href="{{ route('aula.tracking', $cs) }}"><i class="bi bi-people"></i> Seguimiento de estudiantes</a>@endif</div></div>
<div class="row g-3"><div class="{{ $role==='teacher' ? 'col-lg-8' : 'col-12' }}">
@forelse($roots as $node)@include('aula._node', ['node' => $node, 'depth' => 0])@empty<div class="alert alert-light">Aún no hay contenidos publicados.</div>@endforelse
</div>
@if($role==='teacher')<div class="col-lg-4">
<div class="card mb-3"><div class="card-header bg-white fw-semibold">Nueva carpeta / sesión / tema</div><div class="card-body"><form method="post" action="{{ route('aula.section.store', $cs) }}">@csrf
<input name="title" class="form-control form-control-sm mb-1" placeholder="Título" required>
<select name="type" class="form-select form-select-sm mb-1"><option value="sesion">Sesión</option><option value="carpeta">Carpeta</option><option value="tema">Tema</option></select>
<select name="parent_id" class="form-select form-select-sm mb-1"><option value="">(nivel raíz)</option>@foreach($tree as $t)<option value="{{ $t->id }}">{{ $t->title }}</option>@endforeach</select>
<textarea name="summary" class="form-control form-control-sm mb-1" rows="2" placeholder="Descripción"></textarea><button class="btn btn-sm btn-primary">Crear</button></form></div></div>
<div class="card"><div class="card-header bg-white fw-semibold">Nueva actividad</div><div class="card-body"><form method="post" action="{{ route('aula.activity.store', $cs) }}">@csrf
<select name="type" class="form-select form-select-sm mb-1"><option value="tarea">Tarea</option><option value="foro">Foro</option><option value="cuestionario">Cuestionario</option><option value="examen">Examen</option></select>
<input name="title" class="form-control form-control-sm mb-1" placeholder="Título" required>
<select name="vc_section_id" class="form-select form-select-sm mb-1"><option value="">Ubicación: (sin sección)</option>@foreach($tree as $t)<option value="{{ $t->id }}">{{ $t->title }}</option>@endforeach</select>
<textarea name="instructions" class="form-control form-control-sm mb-1" rows="3" placeholder="Instrucciones"></textarea>
<div class="row g-1 mb-1"><div class="col"><label class="small">Abre</label><input type="datetime-local" name="opens_at" class="form-control form-control-sm"></div><div class="col"><label class="small">Cierra</label><input type="datetime-local" name="closes_at" class="form-control form-control-sm"></div></div>
<div class="row g-1 mb-1"><div class="col"><label class="small">Puntaje máx.</label><input type="number" name="max_score" value="20" class="form-control form-control-sm"></div><div class="col"><label class="small">Intentos</label><input type="number" name="max_attempts" value="1" class="form-control form-control-sm"></div><div class="col"><label class="small">Minutos</label><input type="number" name="time_limit_minutes" class="form-control form-control-sm"></div></div>
<select name="evaluation_indicator_id" class="form-select form-select-sm mb-1"><option value="">Vincular a indicador de evaluación (opcional)</option>@foreach($cs->indicators as $i)<option value="{{ $i->id }}">{{ $i->name }}</option>@endforeach</select>
<button class="btn btn-sm btn-primary">Crear actividad</button></form>
<div class="form-text">Formatos permitidos: {{ implode(', ', $allowed) }}</div></div></div></div>@endif
</div>
@php($loose = \App\Models\VcActivity::where('course_section_id',$cs->id)->whereNull('vc_section_id')->when($role==='student', fn($q)=>$q->where('visible',true))->get())
@if($loose->count())<div class="card mt-3"><div class="card-header bg-white fw-semibold">Otras actividades</div><ul class="list-group list-group-flush">@foreach($loose as $a)<li class="list-group-item"><a href="{{ route('aula.activity', $a) }}">{{ ucfirst($a->type) }}: {{ $a->title }}</a></li>@endforeach</ul></div>@endif
@endsection
