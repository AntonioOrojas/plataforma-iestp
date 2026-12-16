@extends('layouts.app')
@section('title', 'Seguimiento de postulaciones')
@section('content')
<div class="row g-2 mb-3">@foreach($stats as $k=>$v)<div class="col-4 col-md-2"><div class="card stat"><div class="card-body p-2"><div class="num fs-4">{{ $v }}</div><div class="small text-muted">{{ $k }}</div></div></div></div>@endforeach</div>
<div class="card"><div class="card-body"><form class="row g-2 mb-2"><div class="col-md-4"><select name="offer" class="form-select form-select-sm" data-autosubmit><option value="">Oferta: todas</option>@foreach($offers as $o)<option value="{{ $o->id }}" @selected(request('offer')==$o->id)>{{ $o->title }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="status" class="form-select form-select-sm" data-autosubmit><option value="">Estado: todos</option>@foreach(['postulado','en_revision','entrevista','seleccionado','descartado'] as $s)<option @selected(request('status')==$s)>{{ $s }}</option>@endforeach</select></div></form>
<table class="table table-sm align-middle"><thead><tr><th>Fecha</th><th>Oferta</th><th>Estudiante</th><th>Programa</th><th>CV</th><th>Estado / notas</th></tr></thead><tbody>
@foreach($rows as $a)<tr><td>{{ $a->created_at->format('d/m/Y') }}</td><td>{{ $a->offer->title }}<div class="small text-muted">{{ $a->offer->company->name }}</div></td><td>{{ $a->student->full_name }}<div class="small text-muted">{{ $a->cover_letter }}</div></td><td class="small">{{ $a->student->program->name }}</td>
<td>@if($a->student->cv?->file_path)<a href="{{ route('jobs.cv.file', $a->student->cv) }}">PDF</a>@endif</td>
<td><form method="post" action="{{ route('jobs.applications.update', $a) }}" class="d-flex gap-1">@csrf<select name="status" class="form-select form-select-sm">@foreach(['postulado','en_revision','entrevista','seleccionado','descartado'] as $s)<option @selected($a->status==$s)>{{ $s }}</option>@endforeach</select><input name="notes" value="{{ $a->notes }}" class="form-control form-control-sm"><button class="btn btn-sm btn-outline-primary">OK</button></form></td></tr>@endforeach
</tbody></table>{{ $rows->links() }}</div></div>
@endsection
