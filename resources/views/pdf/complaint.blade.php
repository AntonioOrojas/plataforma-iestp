@extends('pdf.layout')
@section('body')
<h1>CONSTANCIA DE REGISTRO DE DENUNCIA</h1>
<table class="nob"><tr><td><b>Código:</b> {{ $c->code }}</td><td><b>Fecha de registro:</b> {{ $c->created_at->format('d/m/Y H:i') }}</td></tr>
<tr><td><b>Tipo:</b> {{ \App\Http\Controllers\ComplaintController::CATEGORIES[$c->category] ?? $c->category }}</td><td><b>Denunciante:</b> {{ $c->anonymous ? 'Anónimo' : $c->reporter_name }}</td></tr>
<tr><td colspan="2"><b>Estado:</b> {{ $c->status }}</td></tr></table>
<p>Se deja constancia de que la denuncia ha sido registrada en la Plataforma Virtual del IESTP y será atendida por el área responsable conforme a la normativa vigente, garantizando la confidencialidad de la información.</p>
<p class="small">Puede consultar el estado con su código y clave de seguimiento en: {{ route('public.tracking') }}</p>
@endsection
