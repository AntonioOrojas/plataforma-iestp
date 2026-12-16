<?php

namespace Tests\Feature;

use Tests\TestCase;

/** API de la app móvil (TDR 5.3). */
class ApiTest extends TestCase
{
    private function token(string $email = 'estudiante1@rioja.edu.pe'): string
    {
        return $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'Cambiar.2026', 'device_name' => 'test'])->assertOk()->json('token');
    }

    public function test_student_login_and_all_endpoints(): void
    {
        $h = ['Authorization' => 'Bearer '.$this->token()];
        $this->getJson('/api/v1/me', $h)->assertOk()->assertJsonPath('student.program', 'Arquitectura de Plataformas y Servicios de Tecnologías de la Información');
        $this->getJson('/api/v1/enrollments', $h)->assertOk()->assertJsonCount(2);
        $this->getJson('/api/v1/units', $h)->assertOk()->assertJsonStructure([['code', 'name', 'credits', 'teacher', 'schedule']]);
        $this->getJson('/api/v1/grades', $h)->assertOk()->assertJsonStructure([['period', 'average', 'units' => [['name', 'final', 'indicators']]]]);
        $this->getJson('/api/v1/payments', $h)->assertOk()->assertJsonStructure(['total_debt', 'debts', 'payments']);
        $this->getJson('/api/v1/calendar', $h)->assertOk();
        $this->postJson('/api/v1/auth/logout', [], $h)->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me', $h)->assertUnauthorized();
    }

    public function test_wrong_credentials_and_non_students(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'estudiante1@rioja.edu.pe', 'password' => 'x', 'device_name' => 't'])->assertStatus(422);
        $this->postJson('/api/v1/auth/login', ['email' => 'docente1@rioja.edu.pe', 'password' => 'Cambiar.2026', 'device_name' => 't'])->assertForbidden();
        $this->getJson('/api/v1/grades')->assertUnauthorized();
    }

    public function test_change_password_revokes_other_tokens(): void
    {
        $t1 = $this->token();
        $t2 = $this->token();
        $h = ['Authorization' => 'Bearer '.$t1];
        $this->postJson('/api/v1/auth/password', ['current_password' => 'mala', 'password' => 'Nueva.Clave2027', 'password_confirmation' => 'Nueva.Clave2027'], $h)->assertStatus(422);
        $this->postJson('/api/v1/auth/password', ['current_password' => 'Cambiar.2026', 'password' => 'corta', 'password_confirmation' => 'corta'], $h)->assertStatus(422);
        $this->postJson('/api/v1/auth/password', ['current_password' => 'Cambiar.2026', 'password' => 'Nueva.Clave2027', 'password_confirmation' => 'Nueva.Clave2027'], $h)
            ->assertOk()->assertJsonPath('must_change_password', false);
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me', ['Authorization' => 'Bearer '.$t2])->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me', $h)->assertOk();
    }
}
