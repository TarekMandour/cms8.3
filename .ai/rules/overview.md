---
paths:
  - '**/*'
---

# Project Overview (read this first)

A reusable **Laravel admin-panel starter kit** (Laravel 13, PHP 8.3). Every new project is a copy of this repo, so the structure and conventions below are **fixed on purpose**. Do not "improve" them per project; extend them.

## Stack
- Backend: Laravel, MySQL (tests use in-memory SQLite), `spatie/laravel-permission` (guard `admin`), `spatie/laravel-medialibrary`, `yajra/laravel-datatables`, `maatwebsite/excel` v4, Sanctum, `symfony/html-sanitizer`.
- Admin UI: **Blade + jQuery + DataTables on the Metronic theme** (`public/dash/assets`). No SPA, no Livewire, no Vue/React.
- Two front doors: the **admin dashboard** (`/{locale}/admin/...`, session guard `admin`) and the **mobile/web API** (`/api/v1/...`, Sanctum tokens, model `User`).

## Architecture rule number one: plain MVC, NO service layer
`Route -> permission middleware -> Controller -> Model` (+ a `FormRequest` for validation, a `Resource` for API output).
- One controller per resource. Do **not** add Service, Repository, Action or DTO classes. Shared behaviour goes into traits in `app/Traits` or small classes in `app/Support`.
- Controllers stay thin but are allowed to hold the query and the small business rules of that resource.
- Routes are guarded with `permission:<module> <action>` middleware, never with checks inside controllers (exceptions: the safeguards listed in `permissions-and-auth.md`).

## Where things live
| Thing | Location |
| --- | --- |
| Dashboard controllers | `app/Http/Controllers/Admin` |
| API controllers (versioned) | `app/Http/Controllers/Api/V1` |
| Dashboard routes / API routes | `routes/admin.php` / `routes/api/v1.php` |
| FormRequests (dashboard / API) | `app/Http/Requests` / `app/Http/Requests/Api` |
| API Resources | `app/Http/Resources` |
| Shared controller behaviour | `app/Traits` |
| Helpers (`setting()`, `supportedLocales()`...) | `app/Helpers/Helper.php` |
| Small framework-free classes | `app/Support`, interfaces in `app/Contracts` |
| Views | `resources/views/admin/<module>/` |
| Translations | `lang/{ar,en}/lang.php` (dashboard) and `messages.php` (API / auth) |
| Module generator + stubs | `app/Console/Commands/MakeModule.php`, `stubs/module/` |
| Rules for AI agents (this folder) | `.ai/rules` |

## How to add a feature
1. A new resource (CRUD) -> run `php artisan make:module` (see `make-module.md`). Never hand-copy an old module.
2. Anything else -> follow the closest existing example and the rule file matching the folder you edit (see `index.md`).
3. Add or update tests, then run Pint.

## Definition of done
- `php artisan test --compact` is green (run the narrowest set while working, the full suite before finishing).
- `vendor/bin/pint --dirty --format agent` was run after editing PHP.
- Every new user-facing string exists in **both** `lang/ar` and `lang/en`.
- Every new dashboard action is protected by a permission that the `PermissionSeeder` creates.

## Working with the owner
- The owner writes in Arabic: answer in Arabic, concisely, one decision question at a time when a decision is needed.
- Do not change dependencies (composer/npm) without asking. Do not push to a remote unless told to.
- The database is experimental and rebuildable (`php artisan migrate:fresh --seed`); edit the original migration instead of stacking "alter" migrations while a project is still pre-release.
