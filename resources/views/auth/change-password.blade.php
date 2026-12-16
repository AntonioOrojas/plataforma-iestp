@extends(auth()->user()->must_change_password ? 'layouts.guest' : 'layouts.app')
@section('title', 'Cambiar contraseña')
@section('content')
<div class="@unless(auth()->user()->must_change_password) card card-body col-md-6 @endunless">
@if(auth()->user()->must_change_password)<div class="alert alert-info small">Por seguridad debe cambiar su contraseña inicial antes de continuar.</div>@endif
<form method="post" action="{{ route('password.change.update') }}">@csrf
  <div class="mb-3"><label class="form-label">Contraseña actual</label><input type="password" name="current_password" class="form-control" required autocomplete="current-password"></div>
  <div class="mb-3"><label class="form-label">Nueva contraseña</label><input type="password" name="password" class="form-control" required autocomplete="new-password">
    <div class="form-text">Mínimo 10 caracteres, mayúsculas, minúsculas y números.</div></div>
  <div class="mb-3"><label class="form-label">Confirmar contraseña</label><input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
  <button class="btn btn-primary">Guardar</button>
  @if(auth()->user()->must_change_password)
  </form><form method="post" action="{{ route('logout') }}" class="mt-2">@csrf<button class="btn btn-link p-0">Cerrar sesión</button>@endif
</form>
</div>
@endsection
