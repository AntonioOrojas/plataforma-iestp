<?php

namespace Tests\Feature;

use App\Models;
use App\Support\Tenant;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ServicesFlowTest extends TestCase
{
    private function inRioja(callable $fn)
    {
        return app(Tenant::class)->runAs(Models\Institute::where('code', 'RIOJA')->value('id'), $fn);
    }

    public function test_treasury_issue_and_void_restore_balances(): void
    {
        $this->as('tesoreria@rioja.edu.pe');
        $debt = $this->inRioja(fn () => Models\Debt::where('status', 'pendiente')->first());
        $this->post(route('treasury.issue'), ['student_id' => $debt->student_id, 'payment_method' => 'yape', 'items' => [
            ['selected' => 1, 'debt_id' => $debt->id, 'payment_concept_id' => $debt->payment_concept_id, 'description' => $debt->description, 'amount' => 30, 'quantity' => 1],
        ]])->assertSessionHas('ok');
        $this->assertEquals((float) $debt->amount - 30, (float) $debt->fresh()->balance);
        $this->assertSame('parcial', $debt->fresh()->status);
        $doc = $this->inRioja(fn () => Models\PaymentDocument::latest('id')->first());
        // no se puede pagar más que el saldo
        $this->post(route('treasury.issue'), ['student_id' => $debt->student_id, 'payment_method' => 'efectivo', 'items' => [
            ['selected' => 1, 'debt_id' => $debt->id, 'payment_concept_id' => $debt->payment_concept_id, 'description' => 'x', 'amount' => 9999],
        ]])->assertSessionHasErrors('items');
        $this->post(route('treasury.void', $doc), ['reason' => 'Error de digitación'])->assertSessionHas('ok');
        $this->assertEquals((float) $debt->amount, (float) $debt->fresh()->balance);
        $this->assertSame('anulado', $doc->fresh()->status);
        $this->get(route('treasury.reports', ['mode' => 'diario']))->assertOk()->assertSee('Anulados: 1');
    }

    public function test_public_complaint_constancia_and_tracking(): void
    {
        Mail::fake();
        $inst = Models\Institute::where('code', 'RIOJA')->first();
        $res = $this->post(route('public.complaints.store'), ['institute_id' => $inst->id, 'reporter_name' => 'Denunciante', 'reporter_email' => 'd@x.pe',
            'category' => 'acoso', 'description' => str_repeat('Descripción de hechos. ', 3), 'privacy' => 1]);
        $res->assertRedirect(route('public.complaints.done'));
        $code = session('code');
        $token = session('token');
        $this->assertStringStartsWith('DEN-RIOJ-', $code);
        Mail::assertSent(\App\Mail\SimpleNotice::class);
        $this->post(route('public.tracking.show'), ['code' => $code, 'token' => $token])->assertOk()->assertSee($code);
        $this->post(route('public.tracking.show'), ['code' => $code, 'token' => 'incorrecto'])->assertSessionHasErrors('code');
        $this->post(route('public.tracking.constancia'), ['code' => $code, 'token' => $token])->assertOk()->assertHeader('content-type', 'application/pdf');
        // seguimiento administrativo
        $c = $this->inRioja(fn () => Models\Complaint::where('code', $code)->first());
        $this->as('bienestar@rioja.edu.pe')->post(route('complaints.followup', $c), ['status' => 'en_investigacion', 'note' => 'Se citó a las partes', 'visible_to_reporter' => 1])->assertSessionHas('ok');
        $this->post(route('public.tracking.show'), ['code' => $code, 'token' => $token])->assertSee('Se citó a las partes');
    }

    public function test_procedure_submission_derivation_and_attention(): void
    {
        Mail::fake();
        $inst = Models\Institute::where('code', 'RIOJA')->first();
        $this->post(route('public.procedures.store'), ['institute_id' => $inst->id, 'requester_name' => 'Ciudadano', 'requester_document' => '12345678',
            'requester_email' => 'c@x.pe', 'type' => 'FUT', 'subject' => 'Constancia de egresado', 'body' => 'Solicito constancia.', 'folios' => 1, 'privacy' => 1])
            ->assertRedirect(route('public.procedures.done'));
        $p = $this->inRioja(fn () => Models\ProcedureRequest::latest('id')->first());
        $sec = $this->user('secretaria@rioja.edu.pe');
        $this->as('mesadepartes@rioja.edu.pe')->post(route('procedures.move', $p), ['action' => 'derivacion', 'to_user_id' => $sec->id, 'note' => 'Para atención'])->assertSessionHas('ok');
        $this->assertSame($sec->id, $p->fresh()->current_user_id);
        $this->actingAs($sec)->post(route('procedures.move', $p), ['action' => 'atencion', 'note' => 'Constancia emitida'])->assertSessionHas('ok');
        $this->assertSame('atendido', $p->fresh()->status);
        // un estudiante cualquiera no puede ver el expediente ajeno
        $this->as('estudiante1@rioja.edu.pe')->get(route('procedures.show', $p))->assertForbidden();
    }

    public function test_job_board_cv_apply_and_tracking(): void
    {
        $offer = $this->inRioja(fn () => Models\JobOffer::first());
        $this->as('estudiante1@rioja.edu.pe');
        $this->post(route('jobs.apply', $offer))->assertSessionHasErrors('cv');
        $this->post(route('jobs.cv'), ['profile' => 'Estudiante de APSTI', 'skills' => 'PHP, redes'])->assertSessionHas('ok');
        $this->post(route('jobs.apply', $offer), ['cover_letter' => 'Interesado'])->assertSessionHas('ok');
        $app = $this->inRioja(fn () => Models\JobApplication::first());
        $this->as('bienestar@rioja.edu.pe')->post(route('jobs.applications.update', $app), ['status' => 'entrevista'])->assertSessionHas('ok');
        $this->assertSame('entrevista', $app->fresh()->status);
    }

    public function test_repository_access_level_and_query_log(): void
    {
        $item = $this->inRioja(fn () => Models\RepositoryItem::first());
        $this->as('estudiante1@rioja.edu.pe')->get(route('repository.open', $item))->assertRedirect($item->url);
        $this->assertDatabaseHas('repository_accesses', ['repository_item_id' => $item->id]);
        $item->update(['access_level' => 'administrativo']);
        $this->get(route('repository.open', $item))->assertForbidden();
        $this->get(route('repository.index'))->assertDontSee($item->title);
    }

    public function test_support_ticket_channel(): void
    {
        $this->as('estudiante1@rioja.edu.pe')->post(route('support.store'), ['category' => 'incidencia', 'priority' => 'alta', 'subject' => 'No carga el aula', 'description' => 'Error al abrir'])->assertRedirect();
        $t = $this->inRioja(fn () => Models\SupportTicket::latest('id')->first());
        $this->as('admin@rioja.edu.pe')->post(route('support.reply', $t), ['body' => 'Revisado', 'status' => 'resuelto'])->assertSessionHas('ok');
        $this->assertNotNull($t->fresh()->first_response_at);
        $this->assertSame('resuelto', $t->fresh()->status);
        $this->as('docente1@rioja.edu.pe')->get(route('support.show', $t))->assertForbidden();
    }

    public function test_supervisor_sees_consolidated_dashboard_and_can_switch_institute(): void
    {
        $this->as('supervisor.pp147@dre-sanmartin.gob.pe')->get(route('supervisor.index'))->assertOk()->assertSee('IESTP Rioja')->assertSee('IESTP Alto Mayo');
        $am = Models\Institute::where('code', 'ALTOMAYO')->first();
        $this->post(route('tenant.switch'), ['institute_id' => $am->id])->assertRedirect();
        $this->get(route('dashboard'))->assertSee('IESTP Alto Mayo');
        $this->get(route('users.index'))->assertForbidden(); // solo lectura
    }
}
