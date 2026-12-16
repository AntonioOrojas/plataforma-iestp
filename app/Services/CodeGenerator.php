<?php

namespace App\Services;

use App\Models\Institute;
use App\Models\Program;
use App\Models\Student;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Generación de códigos correlativos (estudiante, denuncia, expediente, ticket). */
class CodeGenerator
{
    public function __construct(private Tenant $tenant) {}

    /** TDR 5.2.1: Generación de Código del Estudiante. Formato configurable por IESTP. */
    public function studentCode(Program $program, int $year): string
    {
        $inst = Institute::findOrFail($this->tenant->id());
        $format = $inst->setting('student_code_format');
        $prefix = strtr($format, ['{INST}' => strtoupper(Str::substr($inst->code, 0, 4)), '{YEAR}' => $year, '{PROG}' => strtoupper($program->code), '{SEQ}' => '']);

        return DB::transaction(function () use ($format, $inst, $year, $program, $prefix) {
            $last = Student::query()->where('code', 'like', $prefix.'%')->lockForUpdate()->orderByDesc('code')->value('code');
            $seq = $last ? ((int) Str::substr($last, strlen($prefix))) + 1 : 1;

            return strtr($format, ['{INST}' => strtoupper(Str::substr($inst->code, 0, 4)), '{YEAR}' => $year, '{PROG}' => strtoupper($program->code), '{SEQ}' => str_pad((string) $seq, 4, '0', STR_PAD_LEFT)]);
        });
    }

    /** Código correlativo anual por IESTP: PREFIJO-INST-AAAA-000001 */
    public function sequential(string $modelClass, string $prefix): string
    {
        $inst = Institute::findOrFail($this->tenant->id());
        $base = sprintf('%s-%s-%d-', $prefix, strtoupper(Str::substr($inst->code, 0, 4)), now()->year);
        $last = $modelClass::query()->where('code', 'like', $base.'%')->orderByDesc('code')->value('code');
        $seq = $last ? ((int) Str::afterLast($last, '-')) + 1 : 1;

        return $base.str_pad((string) $seq, 6, '0', STR_PAD_LEFT);
    }

    public function token(): string
    {
        return Str::random(40);
    }
}
