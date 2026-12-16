@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')
@section('width', 'col-lg-8')
@section('title', 'Mesa de partes virtual')
@section('content')
<div class="@auth card card-body @endauth">
<form method="post" action="{{ route('public.procedures.store') }}" enctype="multipart/form-data">@csrf
<div class="row g-2">
@guest<div class="col-12"><label class="form-label">IESTP destino *</label><select name="institute_id" class="form-select" required><option value="">—</option>@foreach($institutes as $i)<option value="{{ $i->id }}" @selected(old('institute_id')==$i->id)>{{ $i->name }}</option>@endforeach</select></div>@endguest
<div class="col-md-6"><label class="form-label">Nombre / razón social *</label><input name="requester_name" value="{{ old('requester_name', $user?->name) }}" class="form-control" required></div>
<div class="col-md-3"><label class="form-label">DNI / RUC *</label><input name="requester_document" value="{{ old('requester_document', $user?->dni) }}" class="form-control" required></div>
<div class="col-md-3"><label class="form-label">Celular</label><input name="requester_phone" value="{{ old('requester_phone', $user?->phone) }}" class="form-control"></div>
<div class="col-md-6"><label class="form-label">Correo (notificaciones) *</label><input type="email" name="requester_email" value="{{ old('requester_email', $user?->email) }}" class="form-control" required></div>
<div class="col-md-4"><label class="form-label">Tipo de documento *</label><select name="type" class="form-select">@foreach($types as $k=>$v)<option value="{{ $k }}" @selected(old('type')==$k)>{{ $v }}</option>@endforeach</select></div>
<div class="col-md-2"><label class="form-label">Folios *</label><input type="number" name="folios" value="{{ old('folios',1) }}" min="1" class="form-control"></div>
<div class="col-12"><label class="form-label">Asunto *</label><input name="subject" value="{{ old('subject') }}" class="form-control" required></div>
<div class="col-12"><label class="form-label">Fundamentación / detalle de la solicitud *</label><textarea name="body" rows="6" class="form-control" required>{{ old('body') }}</textarea></div>
<div class="col-12"><label class="form-label">Documento adjunto (pdf, docx, jpg, png · máx. 10 MB)</label><input type="file" name="attachment" class="form-control"></div>
<div class="col-12"><div class="form-check"><input type="checkbox" class="form-check-input" name="privacy" value="1" id="priv" required><label for="priv" class="form-check-label small">Declaro que la información es veraz y autorizo el tratamiento de mis datos personales (Ley 29733) para la atención del trámite.</label></div></div>
</div><button class="btn btn-primary mt-3">Enviar trámite</button></form></div>
@endsection
