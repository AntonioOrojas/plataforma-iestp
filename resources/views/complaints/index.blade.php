@extends('layouts.app')
@section('title', 'Denuncias')
@section('content')
<div class="card"><div class="card-body"><form class="row g-2 mb-2"><div class="col-md-3"><select name="status" class="form-select form-select-sm" data-autosubmit><option value="">Estado: todos</option>@foreach(['registrada','en_investigacion','derivada','resuelta','archivada'] as $s)<option @selected(request('status')==$s)>{{ $s }}</option>@endforeach</select></div>
<div class="col text-end"><a class="btn btn-sm btn-outline-danger" href="{{ route('public.complaints.create') }}">Registrar denuncia</a></div></form>
<table class="table table-sm align-middle"><thead><tr><th>Código</th><th>Fecha</th><th>Tipo</th><th>Denunciante</th><th>Responsable</th><th>Estado</th><th></th></tr></thead><tbody>
@foreach($rows as $c)<tr><td>{{ $c->code }}</td><td>{{ $c->created_at->format('d/m/Y') }}</td><td>{{ $categories[$c->category] ?? $c->category }}</td><td>{{ $c->anonymous ? 'Anónimo' : $c->reporter_name }}</td><td>{{ $c->assignee?->name }}</td><td><span class="badge text-bg-info">{{ $c->status }}</span></td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('complaints.show', $c) }}">Atender</a></td></tr>@endforeach
</tbody></table>{{ $rows->links() }}</div></div>
@endsection
