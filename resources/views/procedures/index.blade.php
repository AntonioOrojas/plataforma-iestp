@extends('layouts.app')
@section('title', 'Mesa de partes')
@section('content')
<div class="card"><div class="card-body"><form class="row g-2 mb-2">
<div class="col-md-3"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Expediente, asunto o DNI"></div>
<div class="col-md-2"><select name="status" class="form-select form-select-sm" data-autosubmit><option value="">Estado: todos</option>@foreach(['recibido','derivado','en_proceso','observado','atendido','archivado'] as $s)<option @selected(request('status')==$s)>{{ $s }}</option>@endforeach</select></div>
<div class="col-md-2"><select name="box" class="form-select form-select-sm" data-autosubmit><option value="">Bandeja: todo</option><option value="mios" @selected(request('box')=='mios')>Asignados a mí</option></select></div>
<div class="col text-end"><a class="btn btn-sm btn-primary" href="{{ route('public.procedures.create') }}"><i class="bi bi-plus-lg"></i> Nuevo trámite</a></div></form>
<table class="table table-sm align-middle"><thead><tr><th>Expediente</th><th>Fecha</th><th>Tipo</th><th>Asunto</th><th>Solicitante</th><th>A cargo</th><th>Estado</th><th></th></tr></thead><tbody>
@forelse($rows as $p)<tr><td>{{ $p->code }}</td><td>{{ $p->created_at->format('d/m/Y') }}</td><td>{{ $p->type }}</td><td>{{ \Illuminate\Support\Str::limit($p->subject, 50) }}</td><td class="small">{{ $p->requester_name }}</td><td class="small">{{ $p->currentUser?->name }}</td><td><span class="badge text-bg-info">{{ $p->status }}</span></td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('procedures.show', $p) }}">Ver</a></td></tr>
@empty<tr><td colspan="8" class="text-center text-muted">Sin trámites.</td></tr>@endforelse</tbody></table>{{ $rows->links() }}</div></div>
@endsection
