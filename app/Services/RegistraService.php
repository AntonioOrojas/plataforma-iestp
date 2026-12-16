<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\Enrollment;
use App\Models\EnrollmentGroup;
use App\Models\CourseSection;
use App\Models\DidacticUnit;
use App\Models\EnrollmentUnit;
use App\Models\Institute;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlsDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Importación/Exportación compatible con REGISTRA (MINEDU). */
class RegistraService
{
    public function __construct(private EnrollmentService $enrollments, private CodeGenerator $codes) {}

    private function norm(string $h): string
    {
        return trim(preg_replace('/\s+/', ' ', strtoupper(Str::ascii(str_replace(['_', '.'], ' ', $h)))));
    }

    /** @return array<int, array<string, string|null>> */
    public function readRows(string $path, string $columnsKey = 'import_columns', int $minColumns = 3): array
    {
        $sheet = IOFactory::load($path)->getActiveSheet()->toArray(null, true, false, false);
        // localizar fila de encabezados (primeras 15 filas)
        $map = [];
        $headerRow = null;
        $cfg = config('registra.'.$columnsKey);
        foreach (array_slice($sheet, 0, 15, true) as $i => $row) {
            $found = [];
            foreach ($row as $col => $val) {
                $n = $this->norm((string) $val);
                foreach ($cfg as $field => $aliases) {
                    if (in_array($n, array_map(fn ($a) => $this->norm($a), $aliases), true)) {
                        $found[$field] = $col;
                    }
                }
            }
            if (isset($found['dni']) && count($found) >= $minColumns) {
                $map = $found;
                $headerRow = $i;
                break;
            }
        }
        if ($headerRow === null) {
            throw new \InvalidArgumentException('No se encontró la fila de encabezados (se requiere al menos DNI/NUMERO DOCUMENTO y nombres).');
        }
        $rows = [];
        foreach (array_slice($sheet, $headerRow + 1, null, true) as $i => $row) {
            $r = array_fill_keys(array_keys($cfg), null);
            foreach ($map as $field => $col) {
                $v = $row[$col] ?? null;
                $r[$field] = is_string($v) ? trim($v) : $v;
            }
            if (! empty($r['dni'])) {
                $r['_line'] = $i + 1;
                $rows[] = $r;
            }
        }

        return $rows;
    }

    /**
     * Importa estudiantes y matrículas. Si dry_run = true solo valida.
     *
     * @return array{created_students:int, enrolled:int, skipped:int, errors:array<int,string>}
     */
    public function import(string $path, AcademicPeriod $period, bool $dryRun = false): array
    {
        $rows = $this->readRows($path);
        $res = ['created_students' => 0, 'enrolled' => 0, 'skipped' => 0, 'errors' => [], 'total' => count($rows)];
        $programs = Program::all()->keyBy(fn ($p) => strtoupper($p->code));
        $studentRole = Role::whereNull('institute_id')->where('slug', 'estudiante')->first();

        DB::beginTransaction();
        try {
            foreach ($rows as $r) {
                $line = $r['_line'];
                $dni = preg_replace('/\D/', '', (string) $r['dni']);
                if (strlen($dni) < 8) {
                    $res['errors'][] = "Fila $line: documento inválido.";

                    continue;
                }
                $program = $programs[strtoupper((string) ($r['program_code'] ?? ''))] ?? null;
                $student = Student::where('dni', $dni)->first();
                $program ??= $student?->program;
                if (! $program) {
                    $res['errors'][] = "Fila $line: programa '".($r['program_code'] ?? '')."' no existe.";

                    continue;
                }
                $planId = $student?->study_plan_id ?? $program->studyPlans()->where('active', true)->orderByDesc('year')->value('id');
                if (! $planId) {
                    $res['errors'][] = "Fila $line: el programa {$program->code} no tiene plan de estudios vigente.";

                    continue;
                }
                if (! $student) {
                    $email = filter_var($r['email'] ?? null, FILTER_VALIDATE_EMAIL) ?: null;
                    $student = Student::create([
                        'program_id' => $program->id,
                        'study_plan_id' => $planId,
                        'code' => $r['student_code'] ?: $this->codes->studentCode($program, (int) substr($period->code, 0, 4)),
                        'dni' => $dni,
                        'first_name' => Str::title((string) $r['first_name']),
                        'last_name' => Str::title(trim(($r['last_name_father'] ?? '').' '.($r['last_name_mother'] ?? ''))),
                        'sex' => strtoupper(substr((string) ($r['sex'] ?? ''), 0, 1)) ?: null,
                        'birth_date' => $this->date($r['birth_date'] ?? null),
                        'email' => $email, 'phone' => $r['phone'] ?? null,
                        'admission_period' => $period->code,
                    ]);
                    $this->ensureUser($student, $studentRole);
                    $res['created_students']++;
                }
                $semester = $this->roman((string) ($r['semester'] ?? '1'));
                $group = EnrollmentGroup::firstOrCreate(
                    ['academic_period_id' => $period->id, 'program_id' => $program->id, 'semester' => $semester, 'section' => strtoupper((string) ($r['section'] ?: 'A'))],
                    ['study_plan_id' => $planId, 'capacity' => (int) config('registra.default_group_capacity', 40), 'shift' => strtolower((string) ($r['shift'] ?: 'mañana'))]
                );
                if (Enrollment::where('academic_period_id', $period->id)->where('student_id', $student->id)->exists()) {
                    $res['skipped']++;

                    continue;
                }
                try {
                    $this->enrollments->enroll($student, $group, ['source' => 'registra']);
                    $res['enrolled']++;
                } catch (\Illuminate\Validation\ValidationException $e) {
                    $res['errors'][] = "Fila $line: ".collect($e->errors())->flatten()->first();
                }
            }
            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return $res;
    }

    /**
     * TDR 5.1.3: migración del histórico académico (notas finales por UD y periodo).
     * Requiere que los estudiantes existan (importados antes vía REGISTRA o padrón).
     * Crea periodos históricos cerrados, grupos, secciones con notas cerradas y matrículas source=migracion.
     * Idempotente: re-importar actualiza la nota final de la misma UD/periodo.
     *
     * @return array{total:int, imported:int, updated:int, created_periods:int, errors:array<int,string>}
     */
    public function importHistory(string $path, bool $dryRun = false): array
    {
        $rows = $this->readRows($path, 'history_columns', 4);
        $res = ['total' => count($rows), 'imported' => 0, 'updated' => 0, 'created_periods' => 0, 'errors' => []];
        $passing = (float) (Institute::find(app(\App\Support\Tenant::class)->id())?->setting('passing_grade') ?? 13);

        DB::beginTransaction();
        try {
            foreach ($rows as $r) {
                $line = $r['_line'];
                $dni = preg_replace('/\D/', '', (string) $r['dni']);
                $student = Student::where('dni', $dni)->first();
                if (! $student) {
                    $res['errors'][] = "Fila $line: estudiante con documento $dni no existe.";

                    continue;
                }
                $code = strtoupper(trim((string) $r['period']));
                if (! preg_match('/^(19|20)\d{2}-(I|II|III)$/', $code)) {
                    $res['errors'][] = "Fila $line: periodo '$code' inválido (formato AAAA-I / AAAA-II).";

                    continue;
                }
                $grade = is_numeric(str_replace(',', '.', (string) $r['final_grade'])) ? (float) str_replace(',', '.', (string) $r['final_grade']) : null;
                if ($grade === null || $grade < 0 || $grade > 20) {
                    $res['errors'][] = "Fila $line: nota '".$r['final_grade']."' fuera de la escala vigesimal (0-20).";

                    continue;
                }
                $unit = DidacticUnit::where('study_plan_id', $student->study_plan_id)->where('code', trim((string) $r['unit_code']))->first();
                if (! $unit) {
                    $res['errors'][] = "Fila $line: UD '".$r['unit_code']."' no existe en el plan de estudios del estudiante.";

                    continue;
                }
                $period = AcademicPeriod::where('code', $code)->first();
                if (! $period) {
                    [$y, $term] = explode('-', $code);
                    $first = $term === 'I';
                    $period = AcademicPeriod::create(['code' => $code, 'status' => 'cerrado', 'closed_at' => now(), 'closed_by' => auth()->id(),
                        'starts_on' => $y.($first ? '-03-01' : '-08-01'), 'ends_on' => $y.($first ? '-07-31' : '-12-20')]);
                    $res['created_periods']++;
                } elseif ($period->status !== 'cerrado') {
                    $res['errors'][] = "Fila $line: el periodo $code no está cerrado; las notas de periodos en curso se registran desde el módulo docente.";

                    continue;
                }
                $semester = $r['semester'] ? $this->roman((string) $r['semester']) : $unit->semester;
                $group = EnrollmentGroup::firstOrCreate(
                    ['academic_period_id' => $period->id, 'program_id' => $student->program_id, 'semester' => $semester, 'section' => strtoupper((string) ($r['section'] ?: 'A'))],
                    ['study_plan_id' => $student->study_plan_id, 'capacity' => 200, 'shift' => 'mañana']
                );
                $section = CourseSection::firstOrCreate(
                    ['enrollment_group_id' => $group->id, 'didactic_unit_id' => $unit->id],
                    ['academic_period_id' => $period->id, 'grades_closed' => true, 'progress_percent' => 100, 'evaluation_system' => 'promedio_simple']
                );
                $enrollment = Enrollment::firstOrCreate(
                    ['academic_period_id' => $period->id, 'student_id' => $student->id],
                    ['enrollment_group_id' => $group->id, 'semester' => $semester, 'status' => 'matriculado', 'source' => 'migracion',
                        'enrolled_on' => $period->starts_on, 'created_by' => auth()->id()]
                );
                $final = round($grade, 0, PHP_ROUND_HALF_UP);
                $eu = EnrollmentUnit::firstOrNew(['enrollment_id' => $enrollment->id, 'course_section_id' => $section->id]);
                $eu->exists ? $res['updated']++ : $res['imported']++;
                $eu->fill(['status' => 'matriculado', 'final_grade' => $final, 'approved' => $final >= $passing])->save();
            }
            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return $res;
    }

    public function ensureUser(Student $student, ?Role $role): void
    {
        if ($student->user_id) {
            return;
        }
        $inst = Institute::find($student->institute_id);
        $email = $student->email && ! User::where('email', $student->email)->exists()
            ? $student->email : strtolower($student->code).'@'.Str::slug($inst->code).'.edu.pe';
        $user = User::create([
            'institute_id' => $student->institute_id, 'name' => $student->first_name.' '.$student->last_name,
            'dni' => $student->dni, 'email' => $email,
            // Contraseña inicial = DNI; must_change_password obliga a cambiarla en el primer acceso.
            'password' => Hash::make($student->dni), 'must_change_password' => true,
        ]);
        if ($role) {
            $user->roles()->attach($role);
        }
        $student->update(['user_id' => $user->id]);
    }

    private function roman(string $v): int
    {
        $v = strtoupper(trim($v));
        $map = ['I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6, 'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10];

        return $map[$v] ?? max(1, (int) $v);
    }

    private function date(mixed $v): ?string
    {
        if (! $v) {
            return null;
        }
        if (is_numeric($v)) {
            return XlsDate::excelToDateTimeObject((float) $v)->format('Y-m-d');
        }
        foreach (['d/m/Y', 'Y-m-d', 'd-m-Y'] as $f) {
            $d = \DateTime::createFromFormat($f, (string) $v);
            if ($d) {
                return $d->format('Y-m-d');
            }
        }

        return null;
    }

    public static function romanOf(int $n): string
    {
        return ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'][$n] ?? (string) $n;
    }

    /** Exporta nómina de matrícula del periodo (una fila por UD matriculada). */
    public function exportEnrollments(AcademicPeriod $period): Spreadsheet
    {
        $inst = Institute::find($period->institute_id);
        $rows = EnrollmentUnit::query()->with(['enrollment.student.program', 'enrollment.group', 'courseSection.unit'])
            ->whereHas('enrollment', fn ($q) => $q->where('academic_period_id', $period->id))->get()
            ->map(fn ($eu) => [
                $inst->modular_code, $period->code, $eu->enrollment->student->program->code, $eu->enrollment->student->program->name,
                self::romanOf($eu->enrollment->semester), $eu->enrollment->group?->section, $eu->enrollment->group?->shift,
                $eu->enrollment->student->document_type, $eu->enrollment->student->dni, $eu->enrollment->student->last_name,
                $eu->enrollment->student->first_name, $eu->enrollment->student->sex, $eu->enrollment->student->birth_date?->format('d/m/Y'),
                $eu->enrollment->student->code, strtoupper($eu->enrollment->type), $eu->enrollment->enrolled_on->format('d/m/Y'),
                $eu->courseSection->unit->code, $eu->courseSection->unit->name, $eu->courseSection->unit->credits, strtoupper($eu->status),
            ]);

        return $this->sheet('NOMINA_MATRICULA', config('registra.export_enrollment_headers'), $rows->all());
    }

    public function exportGrades(AcademicPeriod $period): Spreadsheet
    {
        $inst = Institute::find($period->institute_id);
        $passing = $inst->setting('passing_grade');
        $rows = EnrollmentUnit::query()->with(['enrollment.student.program', 'enrollment.group', 'courseSection.unit', 'courseSection.teacher'])
            ->where('status', 'matriculado')
            ->whereHas('enrollment', fn ($q) => $q->where('academic_period_id', $period->id))->get()
            ->map(fn ($eu) => [
                $inst->modular_code, $period->code, $eu->enrollment->student->program->code, self::romanOf($eu->enrollment->semester),
                $eu->enrollment->group?->section, $eu->courseSection->unit->code, $eu->courseSection->unit->name, $eu->courseSection->unit->credits,
                $eu->enrollment->student->dni, $eu->enrollment->student->last_name, $eu->enrollment->student->first_name,
                $eu->final_grade !== null ? (int) $eu->final_grade : '', $eu->final_grade === null ? 'SIN NOTA' : ($eu->final_grade >= $passing ? 'APROBADO' : 'DESAPROBADO'),
                $eu->courseSection->teacher?->full_name,
            ]);

        return $this->sheet('REGISTRO_NOTAS', config('registra.export_grades_headers'), $rows->all());
    }

    public function sheet(string $title, array $headers, array $rows): Spreadsheet
    {
        $ss = new Spreadsheet;
        $ws = $ss->getActiveSheet()->setTitle(substr($title, 0, 31));
        $ws->fromArray($headers, null, 'A1');
        $ws->fromArray($rows, null, 'A2');
        $ws->getStyle('1:1')->getFont()->setBold(true);
        foreach (range(1, count($headers)) as $c) {
            $ws->getColumnDimensionByColumn($c)->setAutoSize(true);
        }

        return $ss;
    }

    public function download(Spreadsheet $ss, string $filename): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->streamDownload(fn () => (new Xlsx($ss))->save('php://output'), $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
