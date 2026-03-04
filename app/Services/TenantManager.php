<?php

namespace App\Services;

use App\Models\Tenant;

class TenantManager
{
    /**
     * Get the current tenant
     */
    public static function getCurrent(): ?Tenant
    {
        return app()->bound('tenant') ? app('tenant') : null;
    }

    /**
     * Get current tenant ID
     */
    public static function getCurrentId(): ?int
    {
        $tenant = static::getCurrent();
        return $tenant?->id;
    }

    /**
     * Get current tenant short code
     */
    public static function getCurrentShortCode(): ?string
    {
        $tenant = static::getCurrent();
        return $tenant?->short_code;
    }

    /**
     * Get all tenants
     */
    public static function getAll()
    {
        return Tenant::all();
    }

    /**
     * Get tenant by ID
     */
    public static function getById($id): ?Tenant
    {
        return Tenant::find($id);
    }

    /**
     * Get tenant by short code
     */
    public static function getByShortCode($shortCode): ?Tenant
    {
        return Tenant::getByShortCode($shortCode);
    }

    /**
     * Get tenant by URL
     */
    public static function getByUrl($url): ?Tenant
    {
        return Tenant::getByUrl($url);
    }
}
