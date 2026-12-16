@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')
@section('title', 'Denuncia registrada')
@section('content')
<div class="@auth card card-body @endauth"><div class="alert alert-success">Su denuncia fue registrada con el código <b>{{ $code }}</b>.</div>
<p>Clave de seguimiento (guárdela, no se mostrará de nuevo): <code class="fs-5">{{ $token }}</code></p>
<form method="post" action="{{ route('public.tracking.constancia') }}">@csrf<input type="hidden" name="code" value="{{ $code }}"><input type="hidden" name="token" value="{{ $token }}"><button class="btn btn-outline-secondary">Descargar constancia de registro (PDF)</button></form>
<p class="small text-muted mt-2">Si indicó un correo, también recibirá la constancia por email.</p></div>
@endsection
