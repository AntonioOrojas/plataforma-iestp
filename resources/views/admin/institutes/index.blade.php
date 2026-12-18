@extends('layouts.app')
@section('title', 'Instituciones')
@section('content')
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
  <form class="d-flex gap-2"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Buscar por nombre o código" aria-label="Buscar"></form>
  <div class="ms-auto"><a class="btn btn-primary btn-sm" href="{{ route('institutes.create') }}"><i class="bi bi-plus-lg"></i> Nueva institución</a></div>
</div>

@if($institutes->isEmpty())
  <div class="card"><div class="card-body text-center py-5">
    <i class="bi bi-buildings fs-1 text-muted"></i>
    <h2 class="h5 mt-2">Aún no hay instituciones registradas</h2>
    <p class="text-muted mb-3">Cree cada institución por separado, con su propio logo, colores, mensaje de bienvenida y administrador.</p>
    <a class="btn btn-primary" href="{{ route('institutes.create') }}"><i class="bi bi-plus-lg"></i> Registrar la primera institución</a>
  </div></div>
@else
<div class="row g-3">
@foreach($institutes as $i)
  <div class="col-md-6 col-xl-4"><div class="card h-100 inst-card">
    <div class="inst-band" style="background:linear-gradient(135deg,{{ $i->brandSecondary() }},{{ $i->brandPrimary() }})">
      @if($i->logoUrl())<img src="{{ $i->logoUrl() }}" alt="Logo {{ $i->name }}" class="inst-logo">@else<span class="inst-initials">{{ \Illuminate\Support\Str::of($i->code)->substr(0, 3) }}</span>@endif
    </div>
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <div><h2 class="h6 mb-0">{{ $i->name }}</h2><div class="small text-muted">{{ $i->code }}@if($i->modular_code) · Cód. modular {{ $i->modular_code }}@endif</div></div>
        @if($i->active)<span class="badge text-bg-success">Activa</span>@else<span class="badge text-bg-secondary">Inactiva</span>@endif
      </div>
      <div class="small mt-2 text-muted">{{ collect([$i->district, $i->province])->filter()->join(', ') }}</div>
      <div class="small mt-1"><i class="bi bi-people"></i> {{ $i->users_count }} usuario(s)</div>
      <div class="small mt-2">Acceso: <code class="user-select-all">{{ $i->loginUrl() }}</code></div>
    </div>
    <div class="card-footer bg-white d-flex flex-wrap gap-1">
      <a class="btn btn-sm btn-outline-primary" href="{{ route('institutes.edit', $i) }}"><i class="bi bi-pencil"></i> Personalizar</a>
      <form method="post" action="{{ route('institutes.toggle', $i) }}" data-confirm="¿{{ $i->active ? 'Desactivar' : 'Activar' }} {{ $i->name }}?">@csrf
        <button class="btn btn-sm btn-outline-secondary">{{ $i->active ? 'Desactivar' : 'Activar' }}</button></form>
      <button class="btn btn-sm btn-outline-danger ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#del{{ $i->id }}" aria-expanded="false"><i class="bi bi-trash"></i></button>
      <div class="collapse w-100" id="del{{ $i->id }}">
        <form method="post" action="{{ route('institutes.destroy', $i) }}" class="mt-2 border-top pt-2">@csrf @method('DELETE')
          <div class="small text-danger mb-1">Borrado definitivo. Solo es posible si la institución aún no tiene información registrada. Escriba <strong>{{ $i->code }}</strong> para confirmar:</div>
          <div class="input-group input-group-sm"><input name="confirm_code" class="form-control" autocomplete="off" required aria-label="Código de confirmación"><button class="btn btn-danger">Eliminar</button></div>
        </form>
      </div>
    </div>
  </div></div>
@endforeach
</div>
@endif
@endsection
