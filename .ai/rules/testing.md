---
paths:
  - tests/**
  - database/factories/**
  - phpunit.xml
---

# Testing

- PHPUnit 12 with **feature tests** as the default. `phpunit.xml` runs an in-memory SQLite DB, `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync`, so queued notifications and broadcasts run immediately. Always `use RefreshDatabase`.
- Dashboard tests use `Tests\Concerns\ActsAsAdmin`:
  - `$this->createAdmin()` -> super admin; `createAdmin('admin')` -> the `admin` role; `createAdmin(['users view', ...])` -> an admin with a custom role holding only those permissions.
  - `$this->ajaxHeaders()` for DataTables/AJAX calls (`X-Requested-With` + JSON accept).
  - Authenticate with `$this->actingAs($admin, 'admin')`, and use the **locale-prefixed URL** (`/en/admin/users`).
- API tests use `$this->actingAs($user, 'sanctum')` or `withToken()`. Replace OTP delivery by binding a fake `OtpSender` that records codes (see `ApiV1Test::setUp`).
- Use factories (`UserFactory`, `AdminFactory`, `CategoryFactory`...). The factories set `is_active = active` explicitly because a model returned by `create()` does not carry DB defaults; keep that in new factories.
- Every module needs tests for: guest redirect, missing permission (403), list + DataTables JSON, store, validation errors (422), update, bulk delete, delete permission, export. `make:module` generates all of these; add more for custom behaviour.
- Test the failure modes that matter (permissions, ownership, inactive accounts, validation, throttling), not framework internals.

## Commands
```bash
php artisan test --compact                       # whole suite
php artisan test --compact --filter=ApiV1Test    # one class
vendor/bin/pint --dirty --format agent           # fix style of changed files
```
On Windows with several PHP versions installed, run artisan/tests with the PHP 8.3 binary the project targets.
