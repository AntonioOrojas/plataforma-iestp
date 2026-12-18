<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Inicio') · {{ $currentInstitute?->name ?? config('branding.platform_name') }}</title>
<link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
@include('partials.brand-vars', ['brandInstitute' => $currentInstitute])
</head>
<body>
<nav class="sidebar">
  <div class="brand d-flex align-items-center gap-2">
    @if($currentInstitute?->logoUrl())<img src="{{ $currentInstitute->logoUrl() }}" alt="" class="brand-logo">@else<i class="bi bi-mortarboard-fill fs-4"></i>@endif
    <div class="lh-sm"><div>{{ $currentInstitute?->name ?? config('branding.platform_name') }}</div>
      <div class="small fw-normal text-white-50">{{ $currentInstitute ? config('branding.platform_name') : config('branding.vendor_name') }}</div></div></div>
  @foreach($menu as $item)
    @if(isset($item['header']))<div class="menu-header">{{ $item['header'] }}</div>
    @else<a href="{{ $item['url'] }}" @class(['active' => $item['active']])><i class="bi bi-{{ $item['icon'] }} me-2"></i>{{ $item['label'] }}</a>@endif
  @endforeach
  <div class="sidebar-footer">@include('partials.vendor-credit', ['light' => true])</div>
</nav>
<div class="main">
  <header class="topbar bg-white border-bottom px-3 py-2 d-flex align-items-center gap-2 sticky-top">
    <button class="btn btn-sm btn-outline-secondary d-lg-none" data-toggle-sidebar><i class="bi bi-list"></i></button>
    <h1 class="h6 mb-0 flex-grow-1">@yield('title', 'Inicio')</h1>
    @if(auth()->user()->isCrossTenant())
      <form method="post" action="{{ route('tenant.switch') }}" class="d-flex">@csrf
        <select name="institute_id" class="form-select form-select-sm" data-autosubmit aria-label="IESTP activo">
          @foreach(\App\Models\Institute::orderBy('name')->get() as $i)<option value="{{ $i->id }}" @selected($i->id === $currentInstitute?->id)>{{ $i->name }}</option>@endforeach
        </select></form>
    @endif
    <div class="dropdown">
      <button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-person-circle"></i> {{ auth()->user()->name }}</button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li class="dropdown-item-text small text-muted">{{ auth()->user()->roles->pluck('name')->join(', ') }}</li>
        <li><a class="dropdown-item" href="{{ route('password.change') }}">Cambiar contraseña</a></li>
        <li><form method="post" action="{{ route('logout') }}">@csrf<button class="dropdown-item">Cerrar sesión</button></form></li>
      </ul>
    </div>
  </header>
  <main class="p-3 p-md-4">
    @include('partials.flash')
    @yield('content')
  </main>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body></html>
