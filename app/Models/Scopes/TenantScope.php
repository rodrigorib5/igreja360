<?php

namespace App\Models\Scopes;

use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (Auth::check() && Auth::user()->isSuperAdmin()) {
            return;
        }

        $context = app(TenantContext::class);

        if ($context->isResolved()) {
            $builder->where($model->getTable().'.ig001_church_id', $context->get()->getKey());
        }
    }
}
