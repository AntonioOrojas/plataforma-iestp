<!doctype html><html lang="es"><head><meta charset="utf-8"><style>
@page{margin:28px 30px}body{font-family:DejaVu Sans,sans-serif;font-size:10px;color:#111}
h1{font-size:14px;text-align:center;margin:4px 0}h2{font-size:11px;margin:8px 0 4px}
table{width:100%;border-collapse:collapse}td,th{border:1px solid #777;padding:3px 4px}th{background:#e8eef5}
.nob td{border:0;padding:1px 4px}.c{text-align:center}.r{text-align:right}.head{border-bottom:2px solid #0b5394;margin-bottom:8px;padding-bottom:4px}
.small{font-size:8.5px;color:#444}.sign{margin-top:50px}.sign td{border:0;text-align:center;padding-top:30px}.fail{color:#b00}
</style></head><body>
<div class="head"><table class="nob"><tr><td><b>{{ $inst->name }}</b><br><span class="small">Cód. modular: {{ $inst->modular_code }} · {{ $inst->address }}</span></td>
<td class="r small">Gobierno Regional San Martín<br>Dirección Regional de Educación<br>Emitido: {{ now()->format('d/m/Y H:i') }}</td></tr></table></div>
@yield('body')
</body></html>
