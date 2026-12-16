<?php

namespace Tests\Feature;

use App\Models;
use App\Support\Tenant;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Recorre el menú de cada rol y las vistas de detalle principales: todo debe responder 200. */
class SmokeTest extends TestCase
{
    public static function roles(): array
    {
        return [
            'admin' => ['admin@rioja.edu.pe'], 'secretaria' => ['secretaria@rioja.edu.pe'], 'tesoreria' => ['tesoreria@rioja.edu.pe'],
            'bienestar' => ['bienestar@rioja.edu.pe'], 'mesa' => ['mesadepartes@rioja.edu.pe'], 'biblioteca' => ['biblioteca@rioja.edu.pe'],
            'docente' => ['docente1@rioja.edu.pe'], 'estudiante' => ['estudiante1@rioja.edu.pe'], 'supervisor' => ['supervisor.pp147@dre-sanmartin.gob.pe'],
            'superadmin' => ['superadmin@plataforma-iestp.pe'],
        ];
    }

    #[DataProvider('roles')]
    public function test_every_menu_entry_renders(string $email): void
    {
        $user = $this->user($email);
        $this->actingAs($user);
        foreach (config('menu') as [$label, $route, $perm]) {
            if (! $route || ! $user->canSeeMenu($perm)) {
                continue;
            }
            [$name, $param] = array_pad(explode(':', $route, 2), 2, null);
            $url = route($name, $param ? ['resource' => $param] : []);
            $res = $this->get($url);
            $this->assertContains($res->status(), [200, 302], "$email → $label ($url) devolvió {$res->status()}");
            if ($res->status() === 302) {
                $this->assertStringNotContainsString('login', (string) $res->headers->get('Location'));
            }
        }
    }

    public function test_detail_pages_and_pdfs_render(): void
    {
        $inst = Models\Institute::where('code', 'RIOJA')->first();
        $this->as('admin@rioja.edu.pe');
        [$student, $enrollment, $closed, $open, $activity, $doc] = app(Tenant::class)->runAs($inst->id, fn () => [
            Models\Student::first(), Models\Enrollment::first(),
            Models\CourseSection::where('grades_closed', true)->first(), Models\CourseSection::where('grades_closed', false)->first(),
            Models\VcActivity::first(), Models\PaymentDocument::first(),
        ]);
        foreach ([
            route('students.show', $student), route('students.edit', $student), route('enrollments.show', $enrollment),
            route('teacher.show', $closed), route('teacher.grades', $open), route('teacher.attendance', $open), route('teacher.absence-risk', $closed),
            route('aula.course', $open), route('aula.activity', $activity), route('aula.tracking', $open),
            route('treasury.student', $student), route('admissions.report'), route('enrollments.report'),
            route('reports.merit', ['period' => $closed->academic_period_id, 'program' => $student->program_id]),
            route('crud.create', 'didactic-units'), route('crud.edit', ['didactic-units', Models\DidacticUnit::withoutGlobalScopes()->first()->id]),
            route('users.create'), route('roles.create'), route('admissions.create'),
        ] as $url) {
            $r = $this->get($url);
            $this->assertSame(200, $r->status(), "$url → {$r->status()} ".substr(strip_tags((string) $r->getContent()), 0, 300));
        }
        foreach ([route('enrollments.ficha', $enrollment), route('reports.acta', $closed), route('reports.acta-aux', $closed),
            route('reports.boleta', $enrollment), route('reports.record', $student), route('treasury.pdf', $doc)] as $pdf) {
            $this->get($pdf)->assertOk()->assertHeader('content-type', 'application/pdf');
        }
        $this->get(route('registra.export', ['period' => $closed->academic_period_id, 'type' => 'notas']))->assertOk();
    }

    public function test_public_pages(): void
    {
        foreach (['login', 'public.complaints.create', 'public.procedures.create', 'public.tracking'] as $r) {
            $this->get(route($r))->assertOk();
        }
    }

    public function test_institute_access_link(): void
    {
        $this->get('/acceso/rioja')->assertOk()->assertSee('Iniciar sesión');
        $this->get('/acceso/noexiste')->assertNotFound();
    }
}
