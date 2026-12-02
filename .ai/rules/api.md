---
paths:
  - routes/api.php
  - routes/api/**
  - app/Http/Controllers/Api/**
  - app/Http/Requests/Api/**
  - app/Http/Resources/**
  - app/Traits/ApiResponse.php
  - app/Models/OtpCode.php
  - app/Contracts/**
  - app/Support/**
  - config/otp.php
  - bootstrap/app.php
---

# API (mobile apps / external front-ends)

## Structure
- `routes/api.php` mounts `routes/api/v1.php` under `/api/v1` with the `apiLocale` middleware. A breaking change = a new `routes/api/v2.php` + `Controllers/Api/V2`; never change the shape of v1.
- Controllers extend `Api\ApiController` (which uses the `ApiResponse` trait) and live in `Api/V1`. Validation in `Http/Requests/Api/*`. Output through `Http/Resources/*`, never raw models.
- **One response shape**: `{status, message, data}`; lists add `meta {current_page,last_page,per_page,total}` (`$this->paginated(Resource::collection($query->paginate(15)))`); validation errors add `errors`. `bootstrap/app.php` renders 401/403/404/422/429 in this shape for every `api/*` request. Use `$this->success()` / `$this->error()`; do not return `response()->json` by hand.
- Messages come from `lang/*/messages.php`, so they follow `Accept-Language`.

## Authentication
- **Sanctum personal access tokens** for model `User`. Protected routes use `['auth:sanctum', 'activeUser']`; `activeUser` rejects suspended/inactive accounts even if their token is still valid.
- Sign-up is **self-service by phone or email**, password optional:
  `auth/register` -> sends an OTP -> `auth/otp/verify` confirms and returns a token. Until verified, the account cannot log in with a password. A verified phone/email blocks re-registration; an unverified one can be retried (the old unverified row is replaced).
- Password login: `auth/login`. Passwordless: `auth/otp/request` + `auth/otp/verify`. Reset: `auth/password/forgot` + `auth/password/reset` (reset codes are a separate OTP purpose and revoke all tokens). `me/password` lets an OTP-only user set a first password.
- Phone/email are the identity and are normalised by `User::normalizeLogin()` (trim, lowercase email, strip spaces/dashes/parentheses from phones) **everywhere** they are stored or looked up. Users created by an admin in the dashboard are marked verified.
- Rate limits: login/register 5 per minute, OTP request 3 per minute, OTP verify/reset 10 per minute.
- Never reveal whether an account exists (OTP request/forgot always answer success).

## OTP
- `OtpCode::issue($identifier, $purpose)` / `OtpCode::check(...)`: 6 digits (`config/otp.php`), stored hashed, one row per identifier+purpose, TTL 5 min, burned after 5 wrong attempts, consumed on success.
- Delivery is the interface `App\Contracts\OtpSender`. The default `LogOtpSender` only writes to the log. **To use a real SMS/WhatsApp provider, implement the interface and change the binding in `AppServiceProvider::register()`.** Do not call a provider from controllers.

## Resource ownership
Every query on user data goes through the authenticated user (`$request->user()->notifications()->findOrFail($id)`), so another user's id is a 404. Account deletion (`DELETE me`) requires the password when one exists and hard-deletes the user with devices, notifications and tokens.

## Adding an endpoint
1. Route in `routes/api/v1.php` (name it `api.v1.*`). 2. FormRequest + Resource. 3. Controller method using `ApiResponse`. 4. Feature tests: unauthenticated -> 401, validation -> 422, ownership -> 404, happy path (see `tests/Feature/ApiV1Test.php`, `ApiBehaviourTest.php`; add the route to the "protected routes" data provider).
