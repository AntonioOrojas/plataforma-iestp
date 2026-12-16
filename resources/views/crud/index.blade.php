@extends('layouts.app')
@section('title', $def['title'])
@section('content')
<div class="card"><div class="card-body">
<form class="row g-2 mb-3" method="get">
  @if(!empty($def['search']))<div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Buscar..."></div>@endif
  @foreach($filterOptions as $f => $opts)
    <div class="col-md-3"><select name="{{ $f }}" class="form-select form-select-sm" data-autosubmit>
      <option value="">{{ $def['fields'][$f][0] ?? 'Filtro' }}: todos</option>
      @foreach($opts as $k => $v)<option value="{{ $k }}" @selected((string)request($f) === (string)$k)>{{ $v }}</option>@endforeach
    </select></div>
  @endforeach
  <div class="col-auto"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button></div>
  <div class="col text-end"><a href="{{ route('crud.create', $def['key']) }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Nuevo {{ $def['singular'] }}</a></div>
</form>
<div class="table-responsive"><table class="table table-sm table-hover align-middle">
<thead><tr>@foreach($def['columns'] as $c => $l)<th>{{ $l }}</th>@endforeach<th class="text-end">Acciones</th></tr></thead>
<tbody>
@forelse($rows as $row)
<tr>
  @foreach($def['columns'] as $c => $l)
    @php($v = data_get($row, $c))
    <td>@if(is_bool($v) || in_array($c, ['active','generated']))<span class="badge text-bg-{{ $v ? 'success' : 'secondary' }}">{{ $v ? 'Sí' : 'No' }}</span>
        @elseif($v instanceof \Carbon\CarbonInterface){{ $v->format('d/m/Y') }}
        @elseif(in_array($c, ['semester','group.semester']) && is_numeric($v)){{ \App\Services\RegistraService::romanOf((int)$v) }}
        @elseif($c === 'weekday'){{ ['','Lun','Mar','Mié','Jue','Vie','Sáb','Dom'][$v] ?? $v }}
        @else{{ $v }}@endif</td>
  @endforeach
  <td class="text-end text-nowrap">
    @foreach($def['row_actions'] ?? [] as [$label, $route, $method])
      <form method="post" action="{{ route($route, $row->id) }}" class="d-inline" data-confirm="¿{{ $label }}?">@csrf<button class="btn btn-sm btn-outline-success">{{ $label }}</button></form>
    @endforeach
    <a href="{{ route('crud.edit', [$def['key'], $row->id]) }}" class="btn btn-sm btn-outline-primary" title="Editar"><i class="bi bi-pencil"></i></a>
    <form method="post" action="{{ route('crud.destroy', [$def['key'], $row->id]) }}" class="d-inline" data-confirm="¿Eliminar este registro?">@csrf @method('DELETE')
      <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="bi bi-trash"></i></button></form>
  </td>
</tr>
@empty<tr><td colspan="99" class="text-center text-muted py-4">Sin registros.</td></tr>@endforelse
</tbody></table></div>
{{ $rows->links() }}
</div></div>
@endsection
