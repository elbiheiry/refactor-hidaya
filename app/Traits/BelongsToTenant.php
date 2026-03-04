<?php

namespace App\Traits;

use App\Models\Tenant;

trait BelongsToTenant
{
    /**
     * Boot the trait
     */
    public static function bootBelongsToTenant()
    {
        // Automatically add tenant_id when creating models
        static::creating(function ($model) {
            if (!$model->tenant_id) {
                $tenant = app()->bound('tenant') ? app('tenant') : null;
                if ($tenant) {
                    $model->tenant_id = $tenant->id;
                }
            }
        });

        // Automatically filter by current tenant when querying
        static::addGlobalScope('tenant', function ($query) {
            $tenant = app()->bound('tenant') ? app('tenant') : null;
            if ($tenant) {
                $query->where('tenant_id', $tenant->id);
            }
        });
    }

    /**
     * Get the tenant that owns this model
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
