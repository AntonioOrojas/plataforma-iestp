@extends('layouts.guest')
@section('title', 'Iniciar sesión')
@section('content')
@isset($institute)<p class="text-center fw-semibold mb-1">{{ $institute->name }}</p>@endisset
<h2 class="h5 mb-3">Iniciar sesión</h2>
<form method="post" action="{{ route('login') }}" autocomplete="on">@csrf
  <div class="mb-3"><label class="form-label" for="email">Correo institucional</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus autocomplete="username"></div>
  <div class="mb-3"><label class="form-label" for="password">Contraseña</label>
    <input id="password" type="password" name="password" class="form-control" required autocomplete="current-password"></div>
  <button class="btn btn-primary w-100">Ingresar</button>
</form>
<p class="small text-muted mt-3 mb-0"><i class="bi bi-shield-lock"></i> Conexión cifrada (HTTPS). Nunca le pediremos su contraseña por correo o teléfono.</p>
<p class="small mt-2 mb-0"><a href="{{ route('public.complaints.create') }}">Registrar una denuncia</a> · <a href="{{ route('public.procedures.create') }}">Mesa de partes virtual</a> · <a href="{{ route('public.tracking') }}">Seguimiento de trámite</a></p>
@endsection
