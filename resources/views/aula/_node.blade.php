<div class="border rounded p-2 mb-2 {{ $node->visible ? '' : 'bg-light' }}" style="margin-left: {{ $depth * 18 }}px">
  <div class="d-flex align-items-center gap-2">
    <i class="bi bi-{{ ['carpeta'=>'folder2','sesion'=>'journal-text','tema'=>'bookmark'][$node->type] }}"></i>
    <span class="fw-semibold">{{ $node->title }}</span><span class="badge text-bg-light">{{ $node->type }}</span>
    @unless($node->visible)<span class="badge text-bg-secondary">oculto</span>@endunless
    @if($role==='teacher')<span class="ms-auto">
      <form class="d-inline" method="post" action="{{ route('aula.section.toggle', $node) }}">@csrf<button class="btn btn-sm btn-link p-0" title="Mostrar/ocultar"><i class="bi bi-eye{{ $node->visible ? '' : '-slash' }}"></i></button></form>
      <form class="d-inline" method="post" action="{{ route('aula.section.destroy', $node) }}" data-confirm="¿Eliminar sección y su contenido?">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0"><i class="bi bi-trash"></i></button></form></span>@endif
  </div>
  @if($node->summary)<div class="small text-muted">{{ $node->summary }}</div>@endif
  <ul class="list-unstyled mb-0 mt-1 small">
    @foreach($node->resources as $r)<li><i class="bi bi-{{ $r->kind==='enlace' ? 'link-45deg' : 'file-earmark' }}"></i> <a href="{{ route('aula.resource', $r) }}" target="_blank" rel="noopener">{{ $r->title }}</a>
      <span class="text-muted">{{ $r->original_name ? '· '.$r->original_name : '' }} · {{ $r->views }} vistas</span>
      @if($role==='teacher')<form class="d-inline" method="post" action="{{ route('aula.resource.destroy', $r) }}" data-confirm="¿Eliminar recurso?">@csrf @method('DELETE')<button class="btn btn-link btn-sm p-0 text-danger"><i class="bi bi-x"></i></button></form>@endif</li>@endforeach
    @foreach($node->activities as $a)<li><i class="bi bi-{{ ['foro'=>'chat-dots','tarea'=>'upload','examen'=>'pencil-square','cuestionario'=>'ui-checks'][$a->type] }}"></i>
      <a href="{{ route('aula.activity', $a) }}">{{ ucfirst($a->type) }}: {{ $a->title }}</a> @if($a->closes_at)<span class="text-muted">· cierra {{ $a->closes_at->format('d/m H:i') }}</span>@endif
      @if($role==='student' && isset($mySubs[$a->id]))<span class="badge text-bg-success">entregado</span>@endif</li>@endforeach
  </ul>
  @if($role==='teacher')
  <details class="mt-1"><summary class="small text-primary">+ Agregar recurso</summary>
  <form method="post" action="{{ route('aula.resource.store', $node) }}" enctype="multipart/form-data" class="row g-1 mt-1">@csrf
    <div class="col-md-4"><input name="title" class="form-control form-control-sm" placeholder="Título" required></div>
    <div class="col-md-2"><select name="kind" class="form-select form-select-sm"><option value="archivo">Archivo</option><option value="enlace">Enlace</option></select></div>
    <div class="col-md-4"><input type="file" name="file" class="form-control form-control-sm" accept="{{ collect($allowed)->map(fn($e)=>'.'.$e)->join(',') }}"><input name="url" class="form-control form-control-sm mt-1" placeholder="https://... (si es enlace)"></div>
    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Subir</button></div></form></details>
  @endif
</div>
@foreach($tree->where('parent_id', $node->id) as $child)@include('aula._node', ['node' => $child, 'depth' => $depth + 1])@endforeach
