# Admin Module

This module handles all administrative tasks including role and permission management using Spatie's Laravel Permission package.

## Features

- **Role Management**: Create, update, delete, and assign permissions to roles
- **Permission Management**: Create, update, delete, and assign permissions to roles
- **Integration with Spatie Laravel Permission**: Full RBAC (Role-Based Access Control) support

## Installation

The module is already generated. Follow these steps to set it up:

### 1. Run Migrations

If you haven't already, publish and run the Spatie Permission migrations:

```bash
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan migrate
```

### 2. Seed Initial Data

Seed the database with default roles and permissions:

```bash
php artisan module:seed Admin
```

This will create the following roles:
- **super-admin**: Has all permissions
- **admin**: Has most administrative permissions
- **editor**: Content management permissions
- **moderator**: Can view and moderate content
- **user**: Basic user permissions

### 3. Update User Model

Make sure your User model uses the HasRoles trait:

```php
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles;
    // ...
}
```

## Routes

All routes are prefixed with `/admin` and protected with `auth` and `admin` middleware:

### Role Routes
- `GET /admin/roles` - List all roles
- `GET /admin/roles/create` - Show create role form
- `POST /admin/roles` - Store new role
- `GET /admin/roles/{id}` - Show role details
- `GET /admin/roles/{id}/edit` - Show edit role form
- `PUT /admin/roles/{id}` - Update role
- `DELETE /admin/roles/{id}` - Delete role

### Permission Routes
- `GET /admin/permissions` - List all permissions
- `GET /admin/permissions/create` - Show create permission form
- `POST /admin/permissions` - Store new permission
- `GET /admin/permissions/{id}` - Show permission details
- `GET /admin/permissions/{id}/edit` - Show edit permission form
- `PUT /admin/permissions/{id}` - Update permission
- `DELETE /admin/permissions/{id}` - Delete permission

## Usage Examples

### Assigning Roles to Users

```php
use App\Models\User;

$user = User::find(1);

// Assign a role
$user->assignRole('admin');

// Assign multiple roles
$user->assignRole(['editor', 'moderator']);

// Remove a role
$user->removeRole('editor');

// Check if user has role
if ($user->hasRole('admin')) {
    // User is an admin
}
```

### Checking Permissions

```php
// Check if user has permission
if ($user->can('edit-users')) {
    // User can edit users
}

// Check via role
if ($user->hasPermissionTo('create-content')) {
    // User has permission to create content
}
```

### Protecting Routes

```php
// In routes/web.php
Route::middleware(['role:admin'])->group(function () {
    // Only admin can access
});

Route::middleware(['permission:edit-users'])->group(function () {
    // Only users with edit-users permission
});

Route::middleware(['role_or_permission:admin|edit-users'])->group(function () {
    // Users with admin role OR edit-users permission
});
```

### Blade Directives

```blade
@role('admin')
    <p>This is visible to administrators only</p>
@endrole

@can('edit-content')
    <button>Edit Content</button>
@endcan

@hasrole('editor|moderator')
    <p>This is visible to editors and moderators</p>
@endhasrole
```

## Controllers

### RoleController
Manages role CRUD operations and permission assignments.

### PermissionController
Manages permission CRUD operations and role assignments.

## Views

Views are located in `Modules/Admin/Resources/views/`:
- `roles/` - Role management views
- `permissions/` - Permission management views

## Dependencies

- `spatie/laravel-permission` - Laravel permission package
- Laravel Framework ^10.x

## Customization

### Adding New Permissions

You can add new permissions in the seeder or create them via the admin interface:

```php
use Spatie\Permission\Models\Permission;

Permission::create(['name' => 'your-permission-name']);
```

### Custom Middleware

The module uses the middleware registered in `app/Http/Kernel.php`:
- `role` - Check user role
- `permission` - Check user permission
- `role_or_permission` - Check either role or permission

## Notes

- All role and permission names should be lowercase and use hyphens (kebab-case)
- The guard_name defaults to 'web' but can be customized for API or other guards
- Remember to clear permission cache after making changes: `php artisan permission:cache-reset`
