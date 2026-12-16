<?php

namespace App\Services;

use App\Models\Institute;
use App\Support\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * TDR 5.1.5: limitar los formatos de archivo en espacios compartidos.
 * - Lista blanca de extensiones configurable por IESTP.
 * - Verificación de MIME real (finfo) coherente con la extensión.
 * - Almacenamiento en disco privado (fuera de /public), nombre aleatorio; descarga solo vía controlador autorizado.
 */
class FileUploadService
{
    /** Mapeo extensión -> prefijos MIME aceptados (detección por contenido). */
    private const MIME_MAP = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/vnd.ms-office', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml', 'application/zip', 'application/octet-stream'],
        'xls' => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml', 'application/zip', 'application/octet-stream'],
        'ppt' => ['application/vnd.ms-powerpoint', 'application/vnd.ms-office', 'application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml', 'application/zip', 'application/octet-stream'],
        'odt' => ['application/vnd.oasis.opendocument.text', 'application/zip'],
        'csv' => ['text/csv', 'text/plain', 'application/csv'],
        'txt' => ['text/plain'],
        'mp4' => ['video/mp4'],
        'mp3' => ['audio/mpeg'],
        'html' => ['text/html', 'text/plain'],
        'zip' => ['application/zip', 'application/x-zip-compressed'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
    ];

    public function __construct(private Tenant $tenant) {}

    public function allowedExtensions(): array
    {
        $inst = Institute::find($this->tenant->id());

        return array_values(array_intersect(
            array_map('strtolower', (array) ($inst?->setting('allowed_extensions') ?? Institute::DEFAULT_SETTINGS['allowed_extensions'])),
            array_keys(self::MIME_MAP)
        ));
    }

    public function maxKilobytes(): int
    {
        $inst = Institute::find($this->tenant->id());

        return (int) ($inst?->setting('max_upload_mb') ?? 50) * 1024;
    }

    /** Reglas de validación para usar en FormRequest / validate(). */
    public function rules(bool $required = false, ?array $restrictTo = null): array
    {
        $ext = $restrictTo ? array_intersect($restrictTo, $this->allowedExtensions()) : $this->allowedExtensions();

        return [$required ? 'required' : 'nullable', 'file', 'max:'.$this->maxKilobytes(), 'extensions:'.implode(',', $ext)];
    }

    /** @return array{path:string, original_name:string, mime:string, size:int} */
    public function store(UploadedFile $file, string $folder, ?array $restrictTo = null): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $allowed = $restrictTo ? array_intersect($restrictTo, $this->allowedExtensions()) : $this->allowedExtensions();
        if (! in_array($ext, $allowed, true)) {
            throw ValidationException::withMessages(['file' => "Formato .$ext no permitido. Permitidos: ".implode(', ', $allowed)]);
        }
        $mime = (string) $file->getMimeType();
        $ok = collect(self::MIME_MAP[$ext] ?? [])->contains(fn ($p) => str_starts_with($mime, $p));
        if (! $ok) {
            throw ValidationException::withMessages(['file' => "El contenido del archivo ($mime) no corresponde a la extensión .$ext."]);
        }
        $dir = 'inst-'.$this->tenant->id().'/'.trim($folder, '/');
        $path = $file->storeAs($dir, Str::uuid().'.'.$ext, 'local');

        return [
            'path' => $path,
            'original_name' => Str::limit(preg_replace('/[^\w\.\- áéíóúñÁÉÍÓÚÑ()]/u', '_', $file->getClientOriginalName()), 200, ''),
            'mime' => $mime,
            'size' => $file->getSize(),
        ];
    }
}
