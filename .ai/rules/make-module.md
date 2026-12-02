---
paths:
  - app/Console/**
  - stubs/module/**
  - tests/Feature/MakeModuleCommandTest.php
---

# The `make:module` generator

**Always create a new CRUD resource with the generator.** It produces a consistent, tested module in one command.

```bash
php artisan make:module Product \
  --fields="name:string,sku:string,price:decimal,notes:text?,in_stock:boolean,released_at:date?" \
  --label-en=Products --label-ar=المنتجات [--pages] [--icon=bi-box-seam] [--force]
php artisan migrate
php artisan db:seed --class=PermissionSeeder
```

- Field syntax `name:type`, trailing `?` = nullable. Types: `string text integer decimal boolean date email`. The **first field is always required** (it is the searchable title column). Reserved names (`id`, `is_active`, timestamps) and unknown types are rejected.
- `is_active` (`active|inactive`) is added automatically to every module.
- `--pages` selects the pages UI style, otherwise modal. `--label-ar` is optional: without it the English label is written into `lang/ar` (a warning is printed) and must be translated by hand.

## What it generates
Model (SoftDeletes, casts), migration, factory, FormRequest, Excel import, controller, `index`/`form` views (+ `create`/`edit` for `--pages`) and `tests/Feature/{Models}Test.php`.

## What it registers (via marker comments - never delete them)
| Marker | File | Receives |
| --- | --- | --- |
| `// <modules:routes>` | `routes/admin.php` | route group + controller `use` |
| `// <modules:permissions>` | `database/seeders/PermissionSeeder.php` | `<perm> view/create/edit/delete` |
| `{{-- <modules:sidebar> --}}` | `resources/views/admin/layout/sidebar.blade.php` | menu item |
| (keys appended) | `lang/ar/lang.php`, `lang/en/lang.php` | module label + field labels |

It is **idempotent**: re-running skips existing files and registrations (`--force` rewrites files only).

## Changing the generator
- Templates are `stubs/module/*.stub` with `[[Token]]` placeholders (`[[Model]]`, `[[Models]]`, `[[models]]`, `[[table]]`, `[[perm]]`, `[[firstField]]`...). Field-specific snippets come from `app/Console/Support/ModuleField.php`.
- If you change a stub, regenerate a throw-away module of both styles, run its generated tests, then delete it (and revert the marker registrations). `MakeModuleCommandTest` runs the command inside a temporary copy of the project (`setBasePath` sandbox), so it never pollutes the repo; keep it that way.
- Generated code must already satisfy Pint.
