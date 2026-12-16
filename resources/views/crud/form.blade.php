@extends('layouts.app')
@section('title', ($item->exists ? 'Editar ' : 'Nuevo ').$def['singular'])
@section('content')
<div class="card"><div class="card-body">
<form method="post" action="{{ $item->exists ? route('crud.update', [$def['key'], $item->id]) : route('crud.store', $def['key']) }}">@csrf
@if($item->exists) @method('PUT') @endif
<div class="row g-3">
@foreach($def['fields'] as $name => $f)
  @php [$label, $type] = $f; $val = old($name, $item->{$name} instanceof \Carbon\CarbonInterface ? $item->{$name}->format('Y-m-d') : $item->{$name}); $req = str_contains($f[2], 'required'); @endphp
  <div class="{{ $type === 'textarea' ? 'col-12' : 'col-md-6' }}">
  @if($type === 'checkbox')
    <div class="form-check mt-4"><input type="hidden" name="{{ $name }}" value="0"><input class="form-check-input" type="checkbox" name="{{ $name }}" id="f_{{ $name }}" value="1" @checked($item->exists ? $val : old($name, true))>
    <label class="form-check-label" for="f_{{ $name }}">{{ $label }}</label></div>
  @else
    <label class="form-label" for="f_{{ $name }}">{{ $label }} @if($req)<span class="text-danger">*</span>@endif</label>
    @if(in_array($type, ['select','model']))
      <select name="{{ $name }}" id="f_{{ $name }}" class="form-select" @required($req)><option value="">— Seleccione —</option>
      @foreach($options[$name] as $k => $v)<option value="{{ $k }}" @selected((string)$val === (string)$k)>{{ $v }}</option>@endforeach</select>
    @elseif($type === 'textarea')
      <textarea name="{{ $name }}" id="f_{{ $name }}" rows="4" class="form-control" @required($req)>{{ $val }}</textarea>
    @else
      <input type="{{ $type === 'time' ? 'time' : $type }}" name="{{ $name }}" id="f_{{ $name }}" value="{{ $type === 'time' && $val ? substr($val,0,5) : $val }}" class="form-control" @required($req) @if($type==='number') step="any" @endif>
    @endif
  @endif
  </div>
@endforeach
</div>
<div class="mt-4"><button class="btn btn-primary">Guardar</button> <a href="{{ route('crud.index', $def['key']) }}" class="btn btn-light">Cancelar</a></div>
</form></div></div>
@endsection
