<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Acceso') · {{ config('app.name') }}</title>
<link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-bg">
<div class="container py-5">
  <div class="row justify-content-center"><div class="@yield('width', 'col-md-5 col-lg-4')">
    <div class="text-center text-white mb-4"><i class="bi bi-mortarboard-fill fs-1"></i><h1 class="h4">Plataforma Virtual IESTP</h1><div class="small opacity-75">Región San Martín</div></div>
    <div class="card"><div class="card-body p-4">@include('partials.flash')@yield('content')</div></div>
    <div class="text-center mt-3 small">
      <a class="link-light" href="{{ route('public.complaints.create') }}">Registrar denuncia</a> ·
      <a class="link-light" href="{{ route('public.procedures.create') }}">Mesa de partes virtual</a> ·
      <a class="link-light" href="{{ route('public.tracking') }}">Seguimiento de trámite</a>
    </div>
  </div></div>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body></html>
