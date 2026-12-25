<?php

namespace App\Models\Concerns;

use App\Models\Scopes\TenantScope;
use App\Models\School;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;

trait BelongsToSchool
{
    protected static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function (Model $model): void {
            $context = app(TenantContext::class);
            $model->school_id ??= $context->id();

            if (! $model->school_id && ! $context->isBypassing()) {
                try {
                    $model->school_id = School::defaultId();
                } catch (\Throwable $e) {
                    // Biarkan null; DB akan menolak jika memang wajib.
                }
            }
        });
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }
}
