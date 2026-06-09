<?php

namespace App\Models\Concerns;

use App\Models\Church;
use App\Models\Scopes\TenantScope;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Automatically scopes Eloquent queries and new records to the current tenant.
 *
 * Add this trait to every business entity that must be isolated per church.
 * The model must have a `church_id` (uuid) column referencing `churches.id`.
 */
trait Tenantable
{
    protected static function bootTenantable(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (self $model): void {
            if (empty($model->church_id) && ! ($model->is_super_admin ?? false)) {
                $church = app(TenantContext::class)->get();

                if ($church) {
                    $model->church_id = $church->id;
                }
            }
        });
    }

    /** @return BelongsTo<Church, $this> */
    public function church(): BelongsTo
    {
        return $this->belongsTo(Church::class);
    }
}
