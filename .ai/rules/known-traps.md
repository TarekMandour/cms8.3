---
paths:
  - '**/*'
---

# Known traps (each one cost time once)

1. **"notifications" means two different things.** Laravel's `notifications` table = inbox messages; our admin-composed messages are `broadcasts`. See `notifications.md`.
2. **Locale prefix is mandatory** for dashboard URLs (`/ar/admin/...`). Tests and links without it get a redirect, not a 200. A fallback route in `routes/web.php` redirects `/admin/...`.
3. **Settings cache.** `setting()` reads a forever-cache that only the `Setting` model flushes. After changing settings in a test or seeder, use the model (or `Cache::forget(Setting::CACHE_KEY)`).
4. **Soft deletes + unique columns.** A soft-deleted user still owns its unique phone/email. Account deletion therefore uses `forceDelete()`; keep that for anything with unique identity columns.
5. **`User` uses `#[Fillable([...])]`**: columns not listed (e.g. `phone_verified_at`) are silently ignored by `create()/fill()`; use `forceFill()`. Factories do not carry DB defaults (`is_active`), so set them explicitly.
6. **Phone/email lookups must be normalised** with `User::normalizeLogin()` / `User::findByLogin()`; comparing raw input misses `" 0100 123 "` or `A@B.com`.
7. **Excel v4** imports/exports need explicit return types on interface methods.
8. **DataTables HTML columns** need `->rawColumns([...])` or they print escaped tags.
9. **AJAX forms**: validation answers 422 JSON only for requests that send `X-Requested-With`/`Accept: application/json`; the modal JS does. In tests pass `ajaxHeaders()`.
10. **Route markers** `// <modules:routes>`, `// <modules:permissions>`, `{{-- <modules:sidebar> --}}` are the generator's insertion points. Deleting them silently disables registration.
11. **Queues**: broadcasts and `GeneralNotification` are queued; a project with `QUEUE_CONNECTION=database` needs a running `queue:work`, otherwise nothing is delivered (the bell stays empty).
12. **Laravel Boost** may rewrite `AGENTS.md` and `.agents/` after `composer update`; those changes are not part of the project's own work.
13. **Windows/PowerShell**: backslashes in one-line `perl`/`sed` edits get mangled; edit files with the editor tools instead.
