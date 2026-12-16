<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TDR 5.2.1 Admisión, 5.2.2 Matrículas, 5.2.3 Académico, 5.2.4 Docente, 5.2.6 Justificaciones.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------- Plan de estudios (5.2.3.3) ----------
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name');
            $table->string('level', 30)->default('Profesional Técnico');
            $table->unsignedTinyInteger('semesters')->default(6);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['institute_id', 'code']);
        });

        Schema::create('study_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('resolution')->nullable();
            $table->unsignedSmallInteger('year');
            $table->unsignedSmallInteger('total_credits')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('study_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('study_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number');
            $table->string('name');
            $table->string('type', 30)->default('formativo'); // formativo | transversal
            $table->string('certification')->nullable();
            $table->timestamps();
        });

        Schema::create('didactic_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('study_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('study_module_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 20);
            $table->string('name');
            $table->unsignedTinyInteger('semester');          // periodo académico I..VI
            $table->unsignedTinyInteger('credits');
            $table->unsignedSmallInteger('theory_hours')->default(0);
            $table->unsignedSmallInteger('practice_hours')->default(0);
            $table->string('type', 30)->default('especifica'); // especifica | empleabilidad | experiencia_formativa
            $table->foreignId('prerequisite_id')->nullable()->constrained('didactic_units')->nullOnDelete();
            $table->timestamps();
            $table->unique(['study_plan_id', 'code']);
        });

        // ---------- Periodos y calendario ----------
        Schema::create('academic_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->string('code', 10);                 // 2026-I
            $table->date('starts_on');
            $table->date('ends_on');
            $table->date('enrollment_starts_on')->nullable();
            $table->date('enrollment_ends_on')->nullable();
            $table->string('status', 15)->default('planificado'); // planificado | abierto | cerrado
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['institute_id', 'code']);
        });

        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_period_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('type', 30)->default('academico'); // academico | matricula | evaluacion | feriado | pago
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // ---------- Personas ----------
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('dni', 15);
            $table->string('first_name');
            $table->string('last_name');
            $table->string('institutional_email')->nullable()->unique(); // 5.2.3.2
            $table->string('personal_email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('specialty')->nullable();
            $table->string('condition', 20)->default('contratado'); // nombrado | contratado
            $table->string('degree')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['institute_id', 'dni']);
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('program_id')->constrained();
            $table->foreignId('study_plan_id')->nullable()->constrained();
            $table->string('code', 30)->unique();        // 5.2.1 Generación de código
            $table->string('document_type', 10)->default('DNI');
            $table->string('dni', 15);
            $table->string('first_name');
            $table->string('last_name');
            $table->char('sex', 1)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->string('ubigeo', 6)->nullable();
            $table->string('admission_type', 20)->default('ordinario');
            $table->string('admission_period', 10)->nullable();
            $table->string('status', 20)->default('activo'); // activo | retirado | egresado | licencia
            $table->timestamps();
            $table->unique(['institute_id', 'dni']);
        });

        // ---------- Admisión (5.2.1) ----------
        Schema::create('admissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_period_id')->constrained();
            $table->foreignId('program_id')->constrained();
            $table->string('type', 20);                  // ordinario | exonerado | traslado_interno | traslado_externo | reingreso
            $table->string('dni', 15);
            $table->string('first_name');
            $table->string('last_name');
            $table->char('sex', 1)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->string('school_origin')->nullable();
            $table->string('origin_institution')->nullable(); // para traslados
            $table->foreignId('previous_student_id')->nullable()->constrained('students'); // reingresos
            $table->decimal('score', 5, 2)->nullable();
            $table->string('status', 20)->default('inscrito'); // inscrito | admitido | no_admitido | anulado
            $table->foreignId('student_id')->nullable()->constrained();
            $table->text('observations')->nullable();
            $table->timestamps();
            $table->unique(['academic_period_id', 'dni', 'program_id']);
        });

        // ---------- Grupos, carga académica y horarios (5.2.2 / 5.2.3.4) ----------
        Schema::create('enrollment_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained();
            $table->foreignId('study_plan_id')->constrained();
            $table->unsignedTinyInteger('semester');
            $table->string('section', 5)->default('A');
            $table->string('shift', 15)->default('mañana');
            $table->unsignedSmallInteger('capacity')->default(40);
            $table->timestamps();
            $table->unique(['academic_period_id', 'program_id', 'semester', 'section'], 'enrollment_groups_unique');
        });

        Schema::create('course_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('didactic_unit_id')->constrained();
            $table->foreignId('teacher_id')->nullable()->constrained()->nullOnDelete();
            $table->string('evaluation_system', 20)->default('indicadores'); // indicadores | promedio_simple
            $table->unsignedTinyInteger('progress_percent')->default(0);     // avance curricular docente
            $table->boolean('grades_closed')->default(false);
            $table->timestamps();
            $table->unique(['enrollment_group_id', 'didactic_unit_id']);
        });

        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_section_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');          // 1=lunes .. 7=domingo
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('room', 50)->nullable();
            $table->timestamps();
        });

        // ---------- Matrícula (5.2.2) ----------
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_period_id')->constrained();
            $table->foreignId('student_id')->constrained();
            $table->foreignId('enrollment_group_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->string('type', 20)->default('regular'); // regular | extemporanea | rezagado
            $table->string('status', 20)->default('matriculado'); // matriculado | retiro_total | anulado
            $table->string('source', 20)->default('plataforma');  // plataforma | registra
            $table->date('enrolled_on');
            $table->string('withdrawal_reason')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['academic_period_id', 'student_id']);
        });

        Schema::create('enrollment_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_section_id')->constrained();
            $table->string('status', 20)->default('matriculado'); // matriculado | retirado
            $table->string('withdrawal_type', 20)->nullable();    // parcial | total | reglamento
            $table->string('withdrawal_reason')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->decimal('final_grade', 4, 2)->nullable();
            $table->boolean('approved')->nullable();
            $table->timestamps();
            $table->unique(['enrollment_id', 'course_section_id']);
        });

        // ---------- Evaluación y asistencia (5.2.4) ----------
        Schema::create('evaluation_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_section_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('weight', 5, 2);                   // % del promedio
            $table->unsignedTinyInteger('position')->default(1);
            $table->timestamps();
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('evaluation_indicator_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 4, 2);                    // escala vigesimal 0-20
            $table->foreignId('recorded_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['enrollment_unit_id', 'evaluation_indicator_id']);
        });

        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_section_id')->constrained()->cascadeOnDelete();
            $table->date('session_date');
            $table->string('topic')->nullable();
            $table->timestamps();
            $table->unique(['course_section_id', 'session_date']);
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attendance_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_unit_id')->constrained()->cascadeOnDelete();
            $table->char('status', 1);                         // A asistió | T tardanza | J justificada | F falta
            $table->string('note')->nullable();
            $table->timestamps();
            $table->unique(['attendance_session_id', 'enrollment_unit_id']);
        });

        // 5.2.6 Justificación de inasistencias (por docente / por administrativo)
        Schema::create('absence_justifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_section_id')->nullable()->constrained()->nullOnDelete();
            $table->date('from_date');
            $table->date('to_date');
            $table->string('reason');
            $table->string('attachment_path')->nullable();
            $table->string('origin', 20);                      // docente | administrativo
            $table->string('status', 15)->default('pendiente'); // pendiente | aprobada | rechazada
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'absence_justifications', 'attendances', 'attendance_sessions', 'grades', 'evaluation_indicators',
            'enrollment_units', 'enrollments', 'schedules', 'course_sections', 'enrollment_groups', 'admissions',
            'students', 'teachers', 'calendar_events', 'academic_periods', 'didactic_units', 'study_modules',
            'study_plans', 'programs',
        ] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
