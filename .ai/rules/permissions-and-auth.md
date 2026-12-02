---
paths:
  - database/seeders/PermissionSeeder.php
  - database/seeders/AdminSeeder.php
  - routes/admin.php
  - routes/web.php
  - app/Http/Middleware/**
  - app/Http/Controllers/Auth/**
  - app/Providers/**
  - app/Models/Admin.php
  - app/Http/Controllers/Admin/AdminsController.php
  - app/Http/Controllers/Admin/RolesController.php
---

# Dashboard authentication and permissions

## Guard and routing
- Admins authenticate with the **`admin` guard** (model `App\Models\Admin`, session). End users (`App\Models\User`) never use the dashboard.
- Dashboard routes are registered in `bootstrap/app.php` with prefix `{locale?}/admin`, name prefix `admin.`, and live in `routes/admin.php`. The locale prefix is **mandatory** (`/ar/admin/...`); an unprefixed `/admin/...` is redirected by `SetLocale` through the fallback route in `routes/web.php`.
- The `admin` middleware (`EnsureAdminRole`) requires a logged-in **active** admin (a deactivated admin is signed out on the next request) and makes `admin` the default guard so `@can` and `permission:` middleware work.
- Login (`AdminAuthController`): throttled (5 attempts / 60 s per email+IP), only `is_active = active` may sign in, logout is `POST`.

## Permissions
- Permission names are `"<module> <action>"` with actions `view create edit delete` (plus special ones such as `settings edit`, `dashboard view`). Spatie guard is always `admin`.
- Add new permissions **only** in `PermissionSeeder::$allPermissions` (the generator does this at `// <modules:permissions>`), then run `php artisan db:seed --class=PermissionSeeder`. The seeder uses `firstOrCreate`, so it is safe to re-run.
- Protect routes with `->middleware('permission:<module> <action>')`; the group gets `view`, each write route its own action. Mirror it in Blade with `@can`.
- Roles: `super admin` (constant `Admin::SUPER_ADMIN_ROLE`, all permissions, **bypasses every check through `Gate::before`**, so permissions added later work immediately) and `admin` (everything except role/admin management). Custom roles are created from the dashboard with `guard_name = 'admin'`.
- An admin's role is **only** the Spatie role (`syncRoles`). There is no `role_id` column; the form field is named `role`.

## Safeguards that live in controllers (keep them)
- Only a super admin can assign the super admin role or edit a super admin (403 otherwise).
- An admin cannot delete themselves; the `super admin` role cannot be edited or deleted.
- Role names are unique per guard.

## Do not
- Do not check roles by name in controllers/views (`hasRole('admin')`); check permissions.
- Do not add a second admin table or guard per project; use roles.
