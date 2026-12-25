<?php

namespace App\Tenancy;

use App\Models\School;

final class TenantContext
{
    private ?School $school = null;
    private bool $bypassing = false;

    public function set(?School $school): void
    {
        $this->school = $school;
    }

    public function clear(): void
    {
        $this->school = null;
        $this->bypassing = false;
    }

    public function markBypass(bool $value = true): void
    {
        $this->bypassing = $value;
    }

    public function school(): ?School
    {
        return $this->bypassing ? null : $this->school;
    }

    public function id(): ?int
    {
        $id = $this->school?->id;

        return $this->bypassing || $id === null ? null : (int) $id;
    }

    public function kode(): ?string
    {
        return $this->school()?->kode;
    }

    public function timezone(): string
    {
        return $this->school()?->timezone ?: config('app.timezone', 'UTC');
    }

    public function isBypassing(): bool
    {
        return $this->bypassing;
    }

    /**
     * Jalankan callback tanpa scope tenant (untuk jalur pusat/CLI/audit).
     */
    public function bypass(callable $callback): mixed
    {
        $previousSchool = $this->school;
        $previousBypass = $this->bypassing;

        $this->school = null;
        $this->bypassing = true;

        try {
            return $callback();
        } finally {
            $this->school = $previousSchool;
            $this->bypassing = $previousBypass;
        }
    }
}
