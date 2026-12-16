<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TDR 5.1.5 / 5.17: control de acceso por roles, roles adicionales,
 * menú por rol, trazabilidad (accesos, tiempo de actividad, acciones) y canal de soporte.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();     // ej. matricula.registrar
            $table->string('module', 50)->index();     // ej. matricula
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            // null = rol global (plantilla de sistema); con valor = rol propio del IESTP
            $table->foreignId('institute_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('slug', 60);
            $table->string('name');
            $table->string('description')->nullable();
            $table->boolean('is_system')->default(false); // no editable/eliminable
            $table->timestamps();
            $table->unique(['institute_id', 'slug']);
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'user_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->nullable()->index();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('action', 40);               // created, updated, deleted, login, export...
            $table->string('auditable_type', 120)->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('url', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['auditable_type', 'auditable_id']);
        });

        Schema::create('login_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->index();
            $table->foreignId('institute_id')->nullable()->index();
            $table->string('email')->nullable();
            $table->string('event', 20);               // login, logout, failed, locked
            $table->string('channel', 10)->default('web'); // web | api
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('logged_in_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('logged_out_at')->nullable();
            $table->string('session_id', 100)->nullable()->index();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30)->unique();
            $table->foreignId('user_id')->constrained();
            $table->string('category', 30);           // consulta, incidencia, reclamo
            $table->string('priority', 10)->default('media');
            $table->string('subject');
            $table->text('description');
            $table->string('status', 20)->default('abierto'); // abierto, en_atencion, resuelto, cerrado
            $table->foreignId('assigned_to')->nullable()->constrained('users');
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('support_ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->text('body');
            $table->string('attachment_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['support_ticket_messages', 'support_tickets', 'login_events', 'audit_logs', 'role_user', 'permission_role', 'roles', 'permissions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
