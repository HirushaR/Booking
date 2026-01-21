<?php

namespace App\Support;

use App\Models\Tenant;

class TenantContext
{
    protected static ?Tenant $tenant = null;

    /**
     * Set the current tenant.
     */
    public static function set(Tenant $tenant): void
    {
        static::$tenant = $tenant;
    }

    /**
     * Get the current tenant.
     *
     * @throws \RuntimeException
     */
    public static function get(): Tenant
    {
        if (static::$tenant === null) {
            throw new \RuntimeException('No tenant context set');
        }

        return static::$tenant;
    }

    /**
     * Check if a tenant is set.
     */
    public static function has(): bool
    {
        return static::$tenant !== null;
    }

    /**
     * Clear the tenant context.
     */
    public static function clear(): void
    {
        static::$tenant = null;
    }
}
