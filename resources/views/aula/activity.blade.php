@extends('layouts.app')
@section('title', ucfirst($a->type).': '.$a->title)
@section('content')
<a href="{{ route('aula.course', $a->courseSection) }}" class="small">&larr; {{ $a->courseSection->unit->name }}</a>
<div class="card my-2"><div class="card-body"><div class="small text-muted mb-1">@if($a->opens_at)Abre {{ $a->opens_at->format('d/m/Y H:i') }} · @endif @if($a->closes_at)Cierra {{ $a->closes_at->format('d/m/Y H:i') }} · @endif Puntaje máx. {{ (float)$a->max_score }} · Intentos {{ $a->max_attempts }}</div>
<div style="white-space:pre-line">{{ $a->instructions }}</div></div></div>

@if(in_array($a->type, ['examen','cuestionario']) && $role==='teacher')
<div class="card mb-3"><div class="card-header bg-white fw-semibold">Preguntas ({{ $a->questions->count() }} · {{ $a->questions->sum('points') }} pts)</div><ul class="list-group list-group-flush">
@foreach($a->questions as $q)<li class="list-group-item small"><b>{{ $loop->iteration }}.</b> {{ $q->statement }} <span class="badge text-bg-light">{{ $q->type }} · {{ (float)$q->points }} pts</span>
@if($q->options)<ol start="0">@foreach($q->options as $i=>$o)<li @class(['fw-bold'=>(string)$i===(string)$q->answer])>{{ $o }}</li>@endforeach</ol>@elseif($q->type==='vf') Respuesta: {{ $q->answer }}@endif
<form class="d-inline" method="post" action="{{ route('aula.question.destroy', $q) }}">@csrf @method('DELETE')<button class="btn btn-link btn-sm text-danger p-0">eliminar</button></form></li>@endforeach</ul>
<div class="card-body border-top"><form method="post" action="{{ route('aula.question.store', $a) }}" class="row g-1">@csrf
<div class="col-md-2"><select name="type" class="form-select form-select-sm"><option value="opcion">Opción múltiple</option><option value="vf">Verdadero/Falso</option><option value="abierta">Abierta</option></select></div>
<div class="col-md-10"><input name="statement" class="form-control form-control-sm" placeholder="Enunciado" required></div>
<div class="col-md-6"><textarea name="options" class="form-control form-control-sm" rows="3" placeholder="Opciones, una por línea"></textarea></div>
<div class="col-md-3"><input name="answer" class="form-control form-control-sm" placeholder="Correcta: N° opción (0=primera) o V/F"></div>
<div class="col-md-1"><input name="points" type="number" step="0.25" value="1" class="form-control form-control-sm"></div><div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Agregar</button></div></form></div></div>
@endif

@if($a->type==='foro')
<div class="card mb-3"><div class="card-body">
@if($role!=='monitor')<form method="post" action="{{ route('aula.post', $a) }}" class="mb-3">@csrf<textarea name="body" class="form-control" rows="2" required placeholder="Escribe tu aporte..."></textarea><button class="btn btn-sm btn-primary mt-1">Publicar</button></form>@endif
@foreach($a->posts as $p)<div class="border-start border-3 ps-2 mb-3"><div class="small"><b>{{ $p->user->name }}</b> <span class="text-muted">{{ $p->created_at->diffForHumans() }}</span></div><div style="white-space:pre-line">{{ $p->body }}</div>
@foreach($p->replies as $r)<div class="ms-4 mt-1 border-start ps-2"><div class="small"><b>{{ $r->user->name }}</b> <span class="text-muted">{{ $r->created_at->diffForHumans() }}</span></div><div style="white-space:pre-line">{{ $r->body }}</div></div>@endforeach
@if($role!=='monitor')<form method="post" action="{{ route('aula.post', $a) }}" class="ms-4 mt-1 d-flex gap-1">@csrf<input type="hidden" name="parent_id" value="{{ $p->id }}"><input name="body" class="form-control form-control-sm" placeholder="Responder" required><button class="btn btn-sm btn-outline-primary">Responder</button></form>@endif</div>@endforeach
</div></div>
@elseif($role==='student')
<div class="card mb-3"><div class="card-header bg-white fw-semibold">Mis entregas</div><ul class="list-group list-group-flush">
@forelse($subs as $s)<li class="list-group-item small">Intento {{ $s->attempt }} · {{ $s->submitted_at?->format('d/m/Y H:i') }} · Nota: <b>{{ $s->score ?? 'pendiente' }}</b> @if($s->feedback)<div class="text-muted">Retroalimentación: {{ $s->feedback }}</div>@endif</li>
@empty<li class="list-group-item small text-muted">Sin entregas.</li>@endforelse</ul></div>
@if($subs->count() < $a->max_attempts)
<div class="card"><div class="card-body"><form method="post" action="{{ route('aula.submit', $a) }}" enctype="multipart/form-data">@csrf
@if($a->type==='tarea')<textarea name="body" class="form-control mb-2" rows="4" placeholder="Respuesta (opcional si adjunta archivo)"></textarea><input type="file" name="file" class="form-control mb-2"><div class="form-text mb-2">Formatos permitidos: {{ implode(', ', $allowed) }}</div>
@else @foreach($a->questions as $q)<div class="mb-3"><div class="fw-semibold">{{ $loop->iteration }}. {{ $q->statement }} <span class="small text-muted">({{ (float)$q->points }} pts)</span></div>
@if($q->type==='opcion')@foreach($q->options as $i=>$o)<div class="form-check"><input class="form-check-input" type="radio" name="answers[{{ $q->id }}]" value="{{ $i }}" id="q{{ $q->id }}_{{ $i }}"><label class="form-check-label" for="q{{ $q->id }}_{{ $i }}">{{ $o }}</label></div>@endforeach
@elseif($q->type==='vf')@foreach(['V'=>'Verdadero','F'=>'Falso'] as $k=>$l)<div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="answers[{{ $q->id }}]" value="{{ $k }}" id="q{{ $q->id }}{{ $k }}"><label class="form-check-label" for="q{{ $q->id }}{{ $k }}">{{ $l }}</label></div>@endforeach
@else<textarea name="answers[{{ $q->id }}]" class="form-control" rows="2"></textarea>@endif</div>@endforeach @endif
<button class="btn btn-primary" data-confirm="¿Enviar entrega?">Enviar</button></form></div></div>@endif
@else
<div class="card"><div class="card-header bg-white fw-semibold">Entregas ({{ $subs->count() }}) · Pendientes: {{ $pendingStudents->count() }}</div><div class="table-responsive"><table class="table table-sm mb-0 align-middle">
<thead><tr><th>Estudiante</th><th>Intento</th><th>Fecha</th><th>Respuesta</th><th>Calificación</th></tr></thead><tbody>
@foreach($subs as $s)<tr><td>{{ $s->student->full_name }}</td><td>{{ $s->attempt }}</td><td class="small">{{ $s->submitted_at?->format('d/m H:i') }}</td>
<td class="small">{{ \Illuminate\Support\Str::limit($s->body, 120) }} @if($s->answers)<details><summary>respuestas</summary>@foreach($a->questions as $q)<div>{{ $loop->iteration }}: {{ $s->answers[$q->id] ?? '—' }}</div>@endforeach</details>@endif
@if($s->path)<a href="{{ route('aula.submission.download', $s) }}"><i class="bi bi-paperclip"></i> {{ $s->original_name }}</a>@endif</td>
<td>@if($role==='teacher')<form method="post" action="{{ route('aula.grade', $s) }}" class="d-flex gap-1">@csrf<input type="number" step="0.01" name="score" value="{{ $s->score }}" class="form-control form-control-sm" style="width:80px"><input name="feedback" value="{{ $s->feedback }}" class="form-control form-control-sm" placeholder="Retroalimentación"><button class="btn btn-sm btn-outline-primary">OK</button></form>@else{{ $s->score }}@endif</td></tr>@endforeach
@foreach($pendingStudents as $eu)<tr class="text-muted"><td>{{ $eu->enrollment->student->full_name }}</td><td colspan="4">sin entrega</td></tr>@endforeach
</tbody></table></div></div>
@endif
@endsection
