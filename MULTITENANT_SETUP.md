# Multi-Tenancy Implementation Guide

## Overview
This project has been configured for single-database multi-tenancy. All tenants share the same database, with tenant identification based on the request domain/URL.

## Components

### 1. Tenant Model (`App\Models\Tenant`)
- **Location**: `app/Models/Tenant.php`
- **Table**: `tenants`
- **Columns**:
  - `id` - Primary key
  - `name` - Tenant display name
  - `short_code` - Unique identifier (e.g., 'ksa', 'libya', 'support')
  - `url` - Domain/URL associated with the tenant
  - `logo` - Logo path/URL (nullable)
  - `created_at`, `updated_at` - Timestamps

### 2. Migration
- **File**: `database/migrations/2026_02_17_000001_create_tenants_table.php`
- Creates the `tenants` table with unique constraints on `short_code` and `url`

### 3. Seeder
- **File**: `database/seeders/TenantsTableSeeder.php`
- Initializes 3 tenants:
  - Support: support.hidaya.local
  - KSA: ksa.hidaya.local
  - Libya: libya.hidaya.local

### 4. Middleware
- **File**: `app/Http/Middleware/SetTenant.php`
- Runs on every request to identify the current tenant by domain
- Stores tenant instance in `app('tenant')`
- Returns 404 if tenant not found

### 5. Service
- **File**: `app/Services/TenantManager.php`
- Provides helper methods to access tenant data:
  - `TenantManager::getCurrent()` - Get current tenant
  - `TenantManager::getCurrentId()` - Get current tenant ID
  - `TenantManager::getCurrentShortCode()` - Get current short code
  - `TenantManager::getByShortCode($code)` - Get tenant by short code
  - `TenantManager::getByUrl($url)` - Get tenant by URL

### 6. Trait (Optional)
- **File**: `app/Traits/BelongsToTenant.php`
- Use on models that should be tenant-specific
- Automatically:
  - Adds `tenant_id` to new models
  - Scopes all queries to current tenant

## Usage

### Run Migrations and Seeders
```bash
php artisan migrate
php artisan db:seed
```

### Access Current Tenant in Controllers
```php
use App\Services\TenantManager;

public function index()
{
    $tenant = TenantManager::getCurrent();
    $tenantId = TenantManager::getCurrentId();
    $tenantCode = TenantManager::getCurrentShortCode();
}
```

### Make Models Tenant-Aware
Add the `BelongsToTenant` trait to your models and add a `tenant_id` column:

```php
use App\Traits\BelongsToTenant;

class Post extends Model
{
    use BelongsToTenant;
}
```

In migration:
```php
$table->foreignId('tenant_id')->constrained();
```

### Access Tenant from Request/Blade
```php
// In controller
$tenant = request()->attributes->get('tenant');

// In blade
{{ app('tenant')->name }}
```

## Domain Configuration

Update your local `hosts` file to map domains:
```
127.0.0.1   support.hidaya.local
127.0.0.1   ksa.hidaya.local
127.0.0.1   libya.hidaya.local
```

## Production Considerations

1. **DNS Setup**: Map each tenant's domain to your application server
2. **SSL Certificates**: Use wildcard certificates (e.g., `*.hidaya.local`)
3. **Error Handling**: Customize the 404 response in `SetTenant` middleware
4. **Tenant Isolation**: Use the `BelongsToTenant` trait on all tenant-specific models
5. **Query Optimization**: Add indexes on `short_code` and `url` columns in tenants table

## Extending the System

### Add Tenant-Specific Tenants Parameters
Modify the Tenant model and migration to include additional columns as needed:
- `domain_aliases` (JSON) - For multiple domains per tenant
- `settings` (JSON) - For tenant-specific configurations
- `is_active` (boolean) - Enable/disable tenants
- Custom branding fields

### Implement Tenant Switching
Add an admin panel to switch/manage tenants without changing the domain.

### Add Audit Logging
Track which tenant performed actions by joining models to tenant through the tenant_id.
