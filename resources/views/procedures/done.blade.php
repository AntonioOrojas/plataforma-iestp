@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')
@section('title', 'Trámite registrado')
@section('content')
<div class="@auth card card-body @endauth"><div class="alert alert-success">Su trámite fue registrado con el expediente <b>{{ $code }}</b>.</div>
<p>Clave de seguimiento (guárdela, no se mostrará de nuevo): <code class="fs-5">{{ $token }}</code></p>
<form method="post" action="{{ route('public.tracking.constancia') }}">@csrf<input type="hidden" name="code" value="{{ $code }}"><input type="hidden" name="token" value="{{ $token }}"><button class="btn btn-outline-secondary">Descargar cargo de recepción (PDF)</button></form>
<p class="small text-muted mt-2">Además recibirá el cargo por email.</p></div>
@endsection
