@extends('layouts.app')
@section('title', 'Panel consolidado PP 147')
@section('content')
<div class="card"><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>IESTP</th><th>Estudiantes activos</th><th>Docentes</th><th>Matriculados (periodo abierto)</th><th>Usuarios activos 30 días</th><th>Recursos aula</th><th>Actividades aula</th><th>Repositorio</th><th>Tickets abiertos</th></tr></thead><tbody>
@foreach($institutes as $i)<tr><td>{{ $i->name }}</td>@foreach(['students','teachers','enrollments','logins30','resources','activities','repository','tickets'] as $k)<td>{{ $d[$k][$i->id] ?? 0 }}</td>@endforeach</tr>@endforeach
<tr class="fw-bold"><td>Total</td>@foreach(['students','teachers','enrollments','logins30','resources','activities','repository','tickets'] as $k)<td>{{ collect($d[$k])->sum() }}</td>@endforeach</tr></tbody></table></div></div>
<p class="small text-muted mt-2">Use el selector de IESTP (barra superior) para revisar reportes de cada institución en modo consulta.</p>
@endsection
