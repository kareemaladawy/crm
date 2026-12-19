<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Enforces multi-tenant isolation (FR-014, FR-015): every query against a
 * tenant-scoped model is filtered to the authenticated user's organization.
 * A record belonging to another organization is therefore never returned,
 * so lookups by id resolve as not-found rather than forbidden.
 */
class OrganizationScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (Auth::check()) {
            $builder->where($model->getTable().'.organization_id', Auth::user()->organization_id);
        }
    }
}
