<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TDR 5.2.4/5.2.9 Aula virtual, 5.2.5 Tesorería, 5.2.6 Denuncias, 5.2.7 Bolsa laboral,
 * 5.2.8 Repositorio institucional, 5.2.10 Mesa de partes.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ================= AULA VIRTUAL =================
        Schema::create('vc_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('vc_sections')->cascadeOnDelete();
            $table->string('type', 15)->default('sesion');    // carpeta | sesion | tema
            $table->string('title');
            $table->text('summary')->nullable();
            $table->unsignedSmallInteger('position')->default(1);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });

        Schema::create('vc_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vc_section_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('kind', 10);                      // archivo | enlace
            $table->string('path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('url', 500)->nullable();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
        });

        Schema::create('vc_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vc_section_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 15);                      // foro | tarea | examen | cuestionario
            $table->string('title');
            $table->text('instructions')->nullable();
            $table->dateTime('opens_at')->nullable();
            $table->dateTime('closes_at')->nullable();
            $table->decimal('max_score', 4, 2)->default(20);
            $table->unsignedSmallInteger('time_limit_minutes')->nullable();
            $table->unsignedTinyInteger('max_attempts')->default(1);
            $table->foreignId('evaluation_indicator_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });

        Schema::create('vc_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vc_activity_id')->constrained()->cascadeOnDelete();
            $table->string('type', 15)->default('opcion');   // opcion | vf | abierta
            $table->text('statement');
            $table->json('options')->nullable();             // ["A","B","C"]
            $table->string('answer')->nullable();            // índice o "V"/"F"
            $table->decimal('points', 4, 2)->default(1);
            $table->unsignedSmallInteger('position')->default(1);
            $table->timestamps();
        });

        Schema::create('vc_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vc_activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('attempt')->default(1);
            $table->text('body')->nullable();
            $table->json('answers')->nullable();
            $table->string('path')->nullable();
            $table->string('original_name')->nullable();
            $table->decimal('score', 4, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();
            $table->unique(['vc_activity_id', 'student_id', 'attempt']);
        });

        Schema::create('vc_forum_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vc_activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('parent_id')->nullable()->constrained('vc_forum_posts')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        // ================= TESORERÍA =================
        Schema::create('payment_concepts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name');
            $table->decimal('amount', 10, 2);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['institute_id', 'code']);
        });

        Schema::create('payment_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_concept_id')->constrained();
            $table->foreignId('program_id')->nullable()->constrained(); // null = todos
            $table->string('installment', 50);              // ej. "Cuota 1"
            $table->decimal('amount', 10, 2);
            $table->date('due_on');
            $table->boolean('generated')->default(false);
            $table->timestamps();
        });

        Schema::create('debts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_concept_id')->constrained();
            $table->foreignId('payment_schedule_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_period_id')->nullable()->constrained();
            $table->string('description');
            $table->decimal('amount', 10, 2);
            $table->decimal('balance', 10, 2);
            $table->date('due_on')->nullable();
            $table->string('status', 15)->default('pendiente'); // pendiente | parcial | pagado | anulado
            $table->timestamps();
            $table->index(['student_id', 'status']);
            $table->unique(['student_id', 'payment_schedule_id']);
        });

        Schema::create('payment_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10)->default('recibo');   // recibo | boleta
            $table->string('series', 6);
            $table->unsignedInteger('number');
            $table->foreignId('student_id')->nullable()->constrained();
            $table->string('payer_name');
            $table->string('payer_document', 15)->nullable();
            $table->date('issued_on');
            $table->decimal('total', 10, 2);
            $table->string('payment_method', 20)->default('efectivo');
            $table->string('operation_number', 50)->nullable();
            $table->string('status', 10)->default('emitido'); // emitido | anulado
            $table->string('void_reason')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users');
            $table->foreignId('issued_by')->constrained('users');
            $table->timestamps();
            $table->unique(['institute_id', 'series', 'number']);
            $table->index(['institute_id', 'issued_on']);
        });

        Schema::create('payment_document_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_concept_id')->constrained();
            $table->foreignId('debt_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('amount', 10, 2);
            $table->timestamps();
        });

        // ================= SEGUIMIENTO: DENUNCIAS (5.2.6) =================
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30)->unique();
            $table->string('tracking_token', 64)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('anonymous')->default(false);
            $table->string('reporter_name')->nullable();
            $table->string('reporter_email')->nullable();
            $table->string('reporter_phone', 30)->nullable();
            $table->string('category', 40);                  // hostigamiento_sexual | acoso | discriminacion | violencia | otro
            $table->date('incident_date')->nullable();
            $table->string('incident_place')->nullable();
            $table->string('accused')->nullable();
            $table->text('description');
            $table->string('attachment_path')->nullable();
            $table->string('status', 20)->default('registrada'); // registrada | en_investigacion | derivada | resuelta | archivada
            $table->foreignId('assigned_to')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('complaint_followups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('status', 20);
            $table->text('note');
            $table->boolean('visible_to_reporter')->default(true);
            $table->timestamps();
        });

        // ================= BOLSA LABORAL (5.2.7) =================
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->string('ruc', 11);
            $table->string('name');
            $table->string('sector')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['institute_id', 'ruc']);
        });

        Schema::create('job_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->text('requirements')->nullable();
            $table->string('modality', 20)->default('presencial'); // presencial | remoto | hibrido
            $table->string('contract_type', 30)->default('practicas'); // practicas | plazo_fijo | indeterminado
            $table->string('location')->nullable();
            $table->decimal('salary', 10, 2)->nullable();
            $table->unsignedSmallInteger('vacancies')->default(1);
            $table->date('closes_on')->nullable();
            $table->string('status', 15)->default('publicada'); // borrador | publicada | cerrada
            $table->timestamps();
        });

        Schema::create('student_cvs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('profile')->nullable();
            $table->text('experience')->nullable();
            $table->text('education')->nullable();
            $table->text('skills')->nullable();
            $table->string('linkedin')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
        });

        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_offer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->text('cover_letter')->nullable();
            $table->string('status', 20)->default('postulado'); // postulado | en_revision | entrevista | seleccionado | descartado
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['job_offer_id', 'student_id']);
        });

        // ================= REPOSITORIO INSTITUCIONAL (5.2.8) =================
        Schema::create('repository_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 15);                      // documento | libro | video | tesis | revista
            $table->string('title');
            $table->string('authors')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('publisher')->nullable();
            $table->string('isbn', 20)->nullable();
            $table->string('url', 500);
            $table->text('abstract')->nullable();
            $table->string('keywords')->nullable();
            $table->string('access_level', 15)->default('estudiante'); // publico | estudiante | docente | administrativo
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->fullText(['title', 'authors', 'keywords']);
        });

        Schema::create('repository_accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('repository_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // ================= MESA DE PARTES (5.2.10) =================
        Schema::create('procedure_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30)->unique();
            $table->string('tracking_token', 64)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('requester_name');
            $table->string('requester_document', 15);
            $table->string('requester_email');
            $table->string('requester_phone', 30)->nullable();
            $table->string('type', 20);                      // FUT | carta | solicitud | oficio | otro
            $table->string('subject');
            $table->text('body');
            $table->unsignedSmallInteger('folios')->default(1);
            $table->string('attachment_path')->nullable();
            $table->string('status', 20)->default('recibido'); // recibido | derivado | en_proceso | observado | atendido | archivado
            $table->foreignId('current_user_id')->nullable()->constrained('users');
            $table->timestamp('attended_at')->nullable();
            $table->timestamps();
        });

        Schema::create('procedure_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procedure_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users');
            $table->foreignId('to_user_id')->nullable()->constrained('users');
            $table->string('action', 20);                    // registro | derivacion | observacion | atencion | archivo
            $table->text('note')->nullable();
            $table->string('attachment_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'procedure_movements', 'procedure_requests', 'repository_accesses', 'repository_items',
            'job_applications', 'student_cvs', 'job_offers', 'companies', 'complaint_followups', 'complaints',
            'payment_document_items', 'payment_documents', 'debts', 'payment_schedules', 'payment_concepts',
            'vc_forum_posts', 'vc_submissions', 'vc_questions', 'vc_activities', 'vc_resources', 'vc_sections',
        ] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
