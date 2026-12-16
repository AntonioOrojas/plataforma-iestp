@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')
@section('width', 'col-lg-8')
@section('title', 'Registrar denuncia')
@section('content')
<div class="@auth card card-body @endauth">
<p class="small text-muted">Este canal es confidencial. Sus datos personales se tratan conforme a la Ley N.° 29733 de Protección de Datos Personales y solo serán accesibles por el personal responsable.</p>
<form method="post" action="{{ route('public.complaints.store') }}" enctype="multipart/form-data">@csrf
<div class="row g-2">
@guest<div class="col-12"><label class="form-label">IESTP *</label><select name="institute_id" class="form-select" required><option value="">—</option>@foreach($institutes as $i)<option value="{{ $i->id }}" @selected(old('institute_id')==$i->id)>{{ $i->name }}</option>@endforeach</select></div>
@else<input type="hidden" name="institute_id" value="{{ auth()->user()->institute_id }}">@endguest
<div class="col-12"><div class="form-check"><input type="checkbox" class="form-check-input" name="anonymous" value="1" id="anon" @checked(old('anonymous'))><label for="anon" class="form-check-label">Denuncia anónima (no podrá recibir respuestas por correo salvo que indique uno)</label></div></div>
<div class="col-md-6"><label class="form-label">Nombre completo</label><input name="reporter_name" value="{{ old('reporter_name', auth()->user()?->name) }}" class="form-control"></div>
<div class="col-md-3"><label class="form-label">Correo</label><input type="email" name="reporter_email" value="{{ old('reporter_email', auth()->user()?->email) }}" class="form-control"></div>
<div class="col-md-3"><label class="form-label">Celular</label><input name="reporter_phone" value="{{ old('reporter_phone') }}" class="form-control"></div>
<div class="col-md-4"><label class="form-label">Tipo *</label><select name="category" class="form-select" required>@foreach($categories as $k=>$v)<option value="{{ $k }}" @selected(old('category')==$k)>{{ $v }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Fecha del hecho</label><input type="date" name="incident_date" value="{{ old('incident_date') }}" class="form-control"></div>
<div class="col-md-4"><label class="form-label">Lugar</label><input name="incident_place" value="{{ old('incident_place') }}" class="form-control"></div>
<div class="col-12"><label class="form-label">Persona(s) denunciada(s)</label><input name="accused" value="{{ old('accused') }}" class="form-control"></div>
<div class="col-12"><label class="form-label">Descripción de los hechos *</label><textarea name="description" rows="6" class="form-control" required minlength="20">{{ old('description') }}</textarea></div>
<div class="col-12"><label class="form-label">Evidencia (pdf, jpg, png, docx, mp4 · máx. 10 MB)</label><input type="file" name="attachment" class="form-control"></div>
<div class="col-12"><div class="form-check"><input type="checkbox" class="form-check-input" name="privacy" value="1" id="priv" required><label for="priv" class="form-check-label small">Autorizo el tratamiento de mis datos para la atención de esta denuncia.</label></div></div>
</div><button class="btn btn-danger mt-3">Registrar denuncia</button></form></div>
@endsection
