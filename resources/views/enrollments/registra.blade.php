@extends('layouts.app')
@section('title', 'Importar / exportar REGISTRA')
@section('content')
<div class="row g-3"><div class="col-lg-6"><div class="card"><div class="card-body">
<form method="post" action="{{ route('registra.import') }}" enctype="multipart/form-data">@csrf
<div class="mb-2"><label class="form-label">Periodo destino</label><select name="academic_period_id" class="form-select">@foreach($periods as $p)<option value="{{ $p->id }}">{{ $p->code }}</option>@endforeach</select></div>
<div class="mb-2"><label class="form-label">Archivo exportado de REGISTRA (.xlsx / .csv)</label><input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required></div>
<div class="form-check mb-3"><input type="checkbox" class="form-check-input" name="dry_run" value="1" id="dry" checked><label for="dry" class="form-check-label">Solo validar (simulación, no guarda cambios)</label></div>
<button class="btn btn-primary">Procesar</button></form>
@if($r = session('result'))<hr><div class="alert alert-{{ session('dry') ? 'info' : 'success' }}">{{ session('dry') ? 'Simulación' : 'Importación' }}: {{ $r['total'] }} filas · {{ $r['created_students'] }} estudiantes nuevos · {{ $r['enrolled'] }} matrículas · {{ $r['skipped'] }} ya existían · {{ count($r['errors']) }} errores.</div>
@if($r['errors'])<ul class="small text-danger">@foreach(array_slice($r['errors'],0,100) as $er)<li>{{ $er }}</li>@endforeach</ul>@endif @endif
</div></div></div>
<div class="col-lg-6"><div class="card"><div class="card-body small">
<p class="fw-semibold">Encabezados reconocidos (no importa el orden):</p><table class="table table-sm">@foreach($columns as $f=>$aliases)<tr><td>{{ $f }}</td><td>{{ implode(' / ', $aliases) }}</td></tr>@endforeach</table>
<p class="text-muted">Se crea el estudiante (con cuenta, contraseña inicial = DNI) si no existe, el grupo (programa + periodo académico + sección) y la matrícula con todas las UD del grupo. La exportación en formato REGISTRA se encuentra en Matrículas › Reportes.</p></div></div></div></div>
<div class="card mt-3"><div class="card-body">
<h6 class="card-title">Migración de histórico académico (notas finales de periodos anteriores)</h6>
<div class="row g-3"><div class="col-lg-6">
<form method="post" action="{{ route('registra.history') }}" enctype="multipart/form-data">@csrf
<div class="mb-2"><label class="form-label">Archivo (.xlsx / .csv): una fila por estudiante, periodo y UD</label><input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required></div>
<div class="form-check mb-3"><input type="checkbox" class="form-check-input" name="dry_run" value="1" id="dryh" checked><label for="dryh" class="form-check-label">Solo validar (simulación)</label></div>
<button class="btn btn-primary">Procesar histórico</button></form>
@if($h = session('history'))<hr><div class="alert alert-{{ session('dry') ? 'info' : 'success' }}">{{ session('dry') ? 'Simulación' : 'Migración' }}: {{ $h['total'] }} filas · {{ $h['imported'] }} notas nuevas · {{ $h['updated'] }} actualizadas · {{ $h['created_periods'] }} periodos históricos creados · {{ count($h['errors']) }} errores.</div>
@if($h['errors'])<ul class="small text-danger">@foreach(array_slice($h['errors'],0,100) as $er)<li>{{ $er }}</li>@endforeach</ul>@endif @endif
</div><div class="col-lg-6 small"><table class="table table-sm">@foreach($historyColumns as $f=>$aliases)<tr><td>{{ $f }}</td><td>{{ implode(' / ', $aliases) }}</td></tr>@endforeach</table>
<p class="text-muted">Los estudiantes deben existir previamente. Los periodos inexistentes se crean como cerrados; no se permite cargar notas en periodos abiertos. Re-importar actualiza la nota.</p></div></div>
</div></div>
@endsection
