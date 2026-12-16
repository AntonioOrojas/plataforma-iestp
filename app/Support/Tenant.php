<?php

namespace App\Support;

/**
 * Contexto del IESTP (tenant) para la petición actual.
 *
 * Aislamiento lógico: todas las tablas operativas llevan institute_id y los modelos
 * aplican un global scope (BelongsToInstitute). MariaDB no tiene RLS, por lo que el
 * aislamiento se garantiza en la capa de aplicación + pruebas automatizadas
 * (tests/Feature/TenantIsolationTest).
 */
class Tenant
{
    private ?int $id = null;

    private bool $bypass = false;

    public function set(?int $instituteId): void
    {
        $this->id = $instituteId;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function isSet(): bool
    {
        return $this->id !== null;
    }

    public function bypassing(): bool
    {
        return $this->bypass;
    }

    /** Ejecuta un callback sin scope de tenant (solo para jobs de sistema, seeders, reportes globales del supervisor PP147). */
    public function withoutScope(callable $callback): mixed
    {
        $prev = $this->bypass;
        $this->bypass = true;
        try {
            return $callback();
        } finally {
            $this->bypass = $prev;
        }
    }

    /** Ejecuta un callback dentro de un tenant concreto. */
    public function runAs(int $instituteId, callable $callback): mixed
    {
        $prev = $this->id;
        $this->id = $instituteId;
        try {
            return $callback();
        } finally {
            $this->id = $prev;
        }
    }
}
