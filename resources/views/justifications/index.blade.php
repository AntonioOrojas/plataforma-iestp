@extends('layouts.app')
@section('title', 'Justificación de inasistencias')
@section('content')
<div class="card mb-3"><div class="card-body"><form method="post" action="{{ route('justifications.store') }}" enctype="multipart/form-data" class="row g-2 align-items-end">@csrf
<div class="col-md-2"><label class="form-label small">Código/DNI estudiante</label><input name="student_code" class="form-control form-control-sm" required></div>
<div class="col-md-3"><label class="form-label small">Unidad didáctica (vacío = todas)</label><select name="course_section_id" class="form-select form-select-sm"><option value=""></option>@foreach($sections as $s)<option value="{{ $s->id }}">{{ $s->unit->name }} · {{ $s->group->section }}</option>@endforeach</select></div>
<div class="col-md-2"><label class="form-label small">Desde</label><input type="date" name="from_date" class="form-control form-control-sm" required></div>
<div class="col-md-2"><label class="form-label small">Hasta</label><input type="date" name="to_date" class="form-control form-control-sm" required></div>
<div class="col-md-3"><label class="form-label small">Motivo</label><input name="reason" class="form-control form-control-sm" required></div>
<div class="col-md-4"><input type="file" name="attachment" class="form-control form-control-sm"></div><div class="col-md-2"><button class="btn btn-sm btn-primary">Registrar</button></div></form></div></div>
<div class="card"><table class="table table-sm align-middle mb-0"><thead><tr><th>Estudiante</th><th>UD</th><th>Rango</th><th>Motivo</th><th>Origen</th><th>Estado</th><th></th></tr></thead><tbody>
@foreach($rows as $j)<tr><td>{{ $j->student->full_name }}</td><td class="small">{{ $j->courseSection?->unit->name ?? 'Todas' }}</td><td>{{ $j->from_date->format('d/m') }}–{{ $j->to_date->format('d/m/Y') }}</td><td class="small">{{ $j->reason }}</td><td>{{ $j->origin }}</td>
<td>{{ $j->status }} @if($j->reviewer)<span class="small text-muted">({{ $j->reviewer->name }})</span>@endif</td>
<td class="text-nowrap">@if($j->status==='pendiente')<form class="d-inline" method="post" action="{{ route('justifications.review', $j) }}">@csrf<button name="decision" value="aprobada" class="btn btn-sm btn-success">Aprobar</button> <button name="decision" value="rechazada" class="btn btn-sm btn-outline-danger">Rechazar</button></form>@endif</td></tr>@endforeach
</tbody></table></div>{{ $rows->links() }}
@endsection
