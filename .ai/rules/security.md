---
paths:
  - app/Models/**
  - app/Support/Html.php
  - app/Http/Controllers/**
  - app/Http/Requests/**
  - resources/views/**
---

# Security rules

- **Rich text is sanitised in the model.** Fields that receive HTML from an editor (`Page.description`, `Broadcast.body`) declare an `Attribute::set(fn ($v) => Html::clean($v))` mutator (`App\Support\Html`, built on `symfony/html-sanitizer`: scripts, event handlers, iframes and `javascript:` URLs are removed). **Any new HTML field must do the same**; only then may a view echo it with `{!! !!}`. Never echo user input with `{!! !!}` otherwise.
- Escaped output (`{{ }}`) is the default. DataTables HTML columns must `e()` every dynamic value (see `DatatableColumns`).
- Mass assignment: never pass `$request->all()`; use `validated()`. Never put `is_active`, roles or verification columns in a public (API) request unless intended.
- Authorisation is by permission middleware on routes (dashboard) and by scoping queries to the authenticated user (API). Do not rely on hiding buttons.
- Passwords: the `hashed` cast hashes on assignment; controllers that already call `Hash::make` are fine (double hashing is skipped). Never log or return passwords, OTP codes (except `LogOtpSender` for local development) or tokens.
- Login endpoints are rate-limited (dashboard `RateLimiter`, API `throttle:`). Keep every new credential-like endpoint (OTP, reset, verification) throttled.
- Uploads: validate `image`/`mimes` and size; store through Medialibrary.
- Debug/test credentials (`admin@admin.com` / `password`, the seeded test user) are for local use only; change them before a project goes online.
