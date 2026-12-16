<?php

namespace Tests\Feature;

use App\Models;
use App\Support\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Evidencia automatizada de los controles del TDR 5.1.5 / 5.17. */
class SecurityTest extends TestCase
{
    private function rioja(): Models\Institute
    {
        return Models\Institute::where('code', 'RIOJA')->first();
    }

    public function test_passwords_are_hashed_not_reversible(): void
    {
        $u = $this->user('admin@rioja.edu.pe');
        $this->assertNotSame('Cambiar.2026', $u->getRawOriginal('password'));
        $this->assertTrue(str_starts_with($u->getRawOriginal('password'), '$2y$') || str_starts_with($u->getRawOriginal('password'), '$argon2'));
        $this->assertTrue(Hash::check('Cambiar.2026', $u->password));
    }

    public function test_login_generic_error_and_lockout_after_failed_attempts(): void
    {
        $res = $this->post('/login', ['email' => 'noexiste@x.pe', 'password' => 'x']);
        $res->assertSessionHasErrors(['email' => 'Credenciales incorrectas.']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'secretaria@rioja.edu.pe', 'password' => 'mala'.$i]);
        }
        $u = $this->user('secretaria@rioja.edu.pe');
        $this->assertTrue($u->isLocked(), 'La cuenta debe bloquearse tras 5 intentos fallidos');
        $this->assertGreaterThanOrEqual(5, Models\LoginEvent::where('email', 'secretaria@rioja.edu.pe')->where('event', 'failed')->count());
    }

    public function test_successful_login_regenerates_session_and_logs_access(): void
    {
        $this->post('/login', ['email' => 'admin@rioja.edu.pe', 'password' => 'Cambiar.2026'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('login_events', ['email' => 'admin@rioja.edu.pe', 'event' => 'login', 'channel' => 'web']);
    }

    public function test_inactive_user_cannot_login_and_is_kicked(): void
    {
        $u = $this->user('mesadepartes@rioja.edu.pe');
        $u->update(['active' => false]);
        $this->post('/login', ['email' => $u->email, 'password' => 'Cambiar.2026'])->assertSessionHasErrors('email');
        $this->actingAs($u)->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_must_change_password_is_enforced(): void
    {
        $u = $this->user('biblioteca@rioja.edu.pe');
        $u->update(['must_change_password' => true]);
        $this->actingAs($u)->get(route('repository.index'))->assertRedirect(route('password.change'));
        $this->actingAs($u)->post(route('password.change.update'), ['current_password' => 'Cambiar.2026', 'password' => 'debil', 'password_confirmation' => 'debil'])->assertSessionHasErrors('password');
        $this->actingAs($u)->post(route('password.change.update'), ['current_password' => 'Cambiar.2026', 'password' => 'NuevaClave2027', 'password_confirmation' => 'NuevaClave2027'])->assertRedirect(route('dashboard'));
        $this->assertFalse($u->fresh()->must_change_password);
    }

    public function test_security_headers_present(): void
    {
        $r = $this->get('/login')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy');
        $csp = $r->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString('unsafe-inline', $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);
        // Todas las cookies HttpOnly: no se emite XSRF-TOKEN legible por JavaScript
        $r->assertCookieMissing('XSRF-TOKEN');
        foreach ($r->headers->getCookies() as $c) {
            $this->assertTrue($c->isHttpOnly(), $c->getName().' sin HttpOnly');
        }
    }

    public function test_views_have_no_inline_styles_or_scripts(): void
    {
        // CSP sin 'unsafe-inline': ninguna vista web (salvo plantillas PDF de dompdf) puede usar style="" ni <script> en línea
        $files = collect(\Illuminate\Support\Facades\File::allFiles(resource_path('views')))
            ->filter(fn ($f) => ! str_contains($f->getPathname(), DIRECTORY_SEPARATOR.'pdf'.DIRECTORY_SEPARATOR));
        foreach ($files as $f) {
            $c = $f->getContents();
            $this->assertDoesNotMatchRegularExpression('/\sstyle="/', $c, $f->getRelativePathname());
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\ssrc=)[^>]*>/', $c, $f->getRelativePathname());
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+="/', $c, $f->getRelativePathname());
        }
    }

    public function test_role_based_access_denied_for_unauthorized_modules(): void
    {
        $this->as('estudiante1@rioja.edu.pe');
        foreach ([route('users.index'), route('roles.index'), route('audit.index'), route('treasury.index'), route('crud.index', 'programs'), route('complaints.index'), route('supervisor.index')] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->as('docente1@rioja.edu.pe')->get(route('enrollments.index'))->assertForbidden();
    }

    public function test_admin_cannot_escalate_to_superadmin_or_grant_foreign_permissions(): void
    {
        $this->as('admin@rioja.edu.pe');
        $super = Models\Role::where('slug', 'superadmin')->first();
        $this->post(route('users.store'), ['name' => 'X', 'email' => 'x@rioja.edu.pe', 'roles' => [$super->id], 'active' => 1])->assertSessionHasErrors('roles.0');
        $p = Models\Permission::where('slug', 'admin.instituciones')->first();
        $this->post(route('roles.store'), ['name' => 'Rol malicioso', 'permissions' => [$p->id]])->assertSessionHasErrors('permissions.0');
        // creación legítima de rol propio (TDR: permitir más roles)
        $ok = Models\Permission::where('slug', 'repositorio.consultar')->first();
        $this->post(route('roles.store'), ['name' => 'Coordinador de área', 'permissions' => [$ok->id]])->assertRedirect(route('roles.index'));
        $this->assertDatabaseHas('roles', ['name' => 'Coordinador de área', 'institute_id' => $this->rioja()->id]);
    }

    public function test_tenant_isolation_between_institutes(): void
    {
        $rioja = $this->rioja();
        [$student, $program] = app(Tenant::class)->runAs($rioja->id, fn () => [Models\Student::first(), Models\Program::first()]);
        $this->as('admin@altomayo.edu.pe');
        $this->get(route('students.show', $student))->assertNotFound();
        $this->get(route('crud.edit', ['programs', $program->id]))->assertNotFound();
        $this->get(route('treasury.student', $student))->assertNotFound();
        // No puede referenciar un programa de otro IESTP (FK forzada)
        $this->post(route('crud.store', 'study-plans'), ['program_id' => $program->id, 'name' => 'X', 'year' => 2026])->assertSessionHasErrors('program_id');
        // Listados no muestran datos ajenos
        $this->get(route('students.index'))->assertDontSee($student->code);
        // Usuarios de otro IESTP no son editables
        $this->get(route('users.edit', $this->user('admin@rioja.edu.pe')->id))->assertNotFound();
    }

    public function test_student_cannot_access_other_student_documents(): void
    {
        $rioja = $this->rioja();
        $other = app(Tenant::class)->runAs($rioja->id, fn () => Models\Enrollment::whereHas('student', fn ($q) => $q->where('user_id', '!=', $this->user('estudiante1@rioja.edu.pe')->id))->first());
        $this->as('estudiante1@rioja.edu.pe');
        $this->get(route('reports.boleta', $other))->assertForbidden();
        $this->get(route('enrollments.ficha', $other))->assertForbidden();
        $this->get(route('reports.record', $other->student_id))->assertForbidden();
    }

    public function test_upload_whitelist_and_mime_validation(): void
    {
        $rioja = $this->rioja();
        $section = app(Tenant::class)->runAs($rioja->id, fn () => Models\VcSection::first());
        $teacherEmail = app(Tenant::class)->runAs($rioja->id, fn () => $section->courseSection->teacher->institutional_email);
        $this->as($teacherEmail);
        // extensión no permitida
        $this->post(route('aula.resource.store', $section), ['title' => 'x', 'kind' => 'archivo', 'file' => UploadedFile::fake()->create('shell.php', 1, 'text/x-php')])->assertSessionHasErrors('file');
        // extensión permitida pero contenido falso (PHP disfrazado de PDF)
        $tmp = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($tmp, '<?php system($_GET["c"]); ?>');
        $fake = new UploadedFile($tmp, 'doc.pdf', null, null, true); // MIME real detectado por contenido (finfo)
        $this->post(route('aula.resource.store', $section), ['title' => 'x', 'kind' => 'archivo', 'file' => $fake])->assertSessionHasErrors('file');
        // archivo válido
        $png = UploadedFile::fake()->image('diagrama.png');
        $this->post(route('aula.resource.store', $section), ['title' => 'Diagrama', 'kind' => 'archivo', 'file' => $png])->assertSessionHasNoErrors();
        // el admin restringe formatos: png deja de ser válido
        $rioja->update(['settings' => array_merge($rioja->settings ?? [], ['allowed_extensions' => ['pdf']])]);
        $this->post(route('aula.resource.store', $section), ['title' => 'x', 'kind' => 'archivo', 'file' => UploadedFile::fake()->image('a.png')])->assertSessionHasErrors('file');
    }

    public function test_sql_injection_payloads_are_inert(): void
    {
        $this->as('admin@rioja.edu.pe');
        foreach (["' OR 1=1 --", "1; DROP TABLE users; --", "%' UNION SELECT password FROM users --"] as $p) {
            $this->get(route('students.index', ['q' => $p]))->assertOk()->assertDontSee('$2y$');
            $this->get(route('crud.index', ['resource' => 'programs', 'q' => $p]))->assertOk();
        }
        $this->assertDatabaseHas('users', ['email' => 'admin@rioja.edu.pe']);
    }

    public function test_xss_payload_is_escaped(): void
    {
        $this->as('admin@rioja.edu.pe');
        $this->post(route('crud.store', 'programs'), ['code' => 'XSS1', 'name' => '<script>alert(1)</script>', 'level' => 'Técnico', 'semesters' => 3, 'active' => 1]);
        $this->get(route('crud.index', 'programs'))->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_actions_are_audited(): void
    {
        $this->as('admin@rioja.edu.pe');
        $this->post(route('crud.store', 'programs'), ['code' => 'AUD1', 'name' => 'Programa auditado', 'level' => 'Técnico', 'semesters' => 3, 'active' => 1]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'created', 'auditable_type' => Models\Program::class, 'user_id' => $this->user('admin@rioja.edu.pe')->id]);
        $this->get(route('audit.index', ['tab' => 'acciones']))->assertOk()->assertSee('Program');
    }
}
