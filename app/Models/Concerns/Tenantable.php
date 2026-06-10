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
 * The model must have an `ig001_church_id` (uuid) column referencing `ig001_churches.ig001_id`.
 */
trait Tenantable
{
    protected static function bootTenantable(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (self $model): void {
            if (empty($model->ig001_church_id) && ! ($model->is_super_admin ?? false)) {
                $church = app(TenantContext::class)->get();

                if ($church) {
                    $model->ig001_church_id = $church->getKey();
                }
            }
        });
    }

    /** @return BelongsTo<Church, $this> */
    public function church(): BelongsTo
    {
        return $this->belongsTo(Church::class, 'ig001_church_id');
    }
}
