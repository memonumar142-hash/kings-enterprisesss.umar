# Kings Enterprises — Security Audit Report

**Audit date:** 16 December 2026  
**Application:** Kings Enterprises Laravel website and administration platform  
**Scope:** Authentication, authorisation and roles, admin route protection, input validation, database access, API rate limiting, session handling, CSRF, XSS/SQL injection protections, environment and secret handling, payment and email webhook verification, customer privacy, dependency audit, and Supabase Row Level Security applicability.

## 1. Executive summary

The application was inspected across routes, middleware, controllers, models, Blade views, configuration, environment templates and dependencies. The existing controls are sound for a small business site, and the following practical upgrades were implemented in this review:

- Added an explicit `role` column for user records (`admin` / `customer`), with existing administrators backfilled to `admin`.
- Made admin access checks role-aware in the admin middleware and admin login flow.
- Added a restrictive security header policy (CSP, HSTS on HTTPS, COOP, frame and referrer controls).
- Kept customer data access scoped to the signed-in owner, and kept private enquiry notes hidden from customers.
- Verified webhook signature checks and CSRF exceptions.
- Re-ran the PHP dependency audit: **no known security advisories**.
- Added automated coverage for roles, headers, enquiry privacy, reports revenue separation and support shortcuts.

No secret values, passwords, API keys or service-role credentials are recorded in this report.

## 2. Controls verified and implemented

### 2.1 Authentication

| Control | Status | Details |
|---|---|---|
| Password storage | Implemented | Laravel hashed cast; passwords are stored as hashes, never plain text. |
| Admin sign-in | Implemented | Password-only admin login uses `Hash::check` against administrator records, or Supabase Auth when configured. |
| Login throttling | Implemented | Admin login uses an IP rate limiter (5 attempts / 60 seconds) plus route throttling. Customer login uses an email + IP limiter. |
| Session regeneration | Implemented | Admin and customer login regenerate the session ID; logout invalidates the session and rotates the CSRF token. |
| Customer registration | Implemented | Server-side validation, password confirmation and minimum length, consent required, new accounts always created as `customer` with `is_admin = false`. |
| Password reset | Implemented | Single-use expiring reset tokens; unknown emails return the same generic response. |
| Email verification | Implemented | Signed verification links, signed-in user check, re-verification required on email change. |

### 2.2 Roles and permissions

| Control | Status | Details |
|---|---|---|
| Role field | Implemented | Migration `2026_12_15_000004_add_role_to_users_table` adds `role`, default `customer`. Existing admins are backfilled to `admin`. |
| Admin authorisation | Implemented | `User::isAdmin()` and `hasRole('admin')`; `EnsureUserIsAdmin` guards the admin route group (`auth` + `admin`). |
| Admin creation | Implemented | `AdminSeeder` and `admin:create` set `is_admin = true` and `role = admin`. |
| Customer isolation | Implemented | Account orders, invoices, addresses, enquiries, quotations and shop orders are queried or checked against the signed-in user. Unauthorised records return 404 or 403. |
| Admin records management | Implemented | Admin routes remain restricted to administrators for orders, invoices, products, enquiries, reports, payments and customers. |

### 2.3 Route, CSRF and rate-limit protection

- All admin routes are under `auth` + `admin` middleware.
- All customer account routes are under `auth`.
- Web forms use Laravel's CSRF middleware and `@csrf` tokens.
- CSRF exemptions exist only for signed webhook endpoints: `webhooks/phonepe`, `webhooks/razorpay`, `webhooks/resend`. Each verifies its own signature before changing state.
- Public write endpoints have throttles (contact, quotation requests, appointments, checkout, assistant, payment initiation and tracking lookups).
- Admin enquiry response endpoint is rate limited (`20,1`).

### 2.4 Input validation and injection protection

- Controllers validate input server-side with Laravel validation rules, including type, length, enum (`Rule::in`), email, phone regex, quantity bounds, date formats and file MIME/size limits.
- Database queries use Eloquent/query builder parameter binding. Raw SQL fragments found in the review are static expressions or use bound parameters (`whereRaw('lower(name) = ?', [...])`).
- Blade escapes output by default. Raw output (`{!! !!}`) was reviewed and is limited to `nl2br(e(...))` on escaped text, escaped address lines, and JSON-LD encoded with `JSON_HEX_TAG`.
- Enquiry responses are escaped before `nl2br` rendering.
- File uploads are restricted to images with MIME and size validation.

### 2.5 Sessions and cookies

- `SESSION_ENCRYPT` defaults to true.
- `SESSION_HTTP_ONLY` defaults to true.
- `SESSION_SAME_SITE` defaults to `lax`.
- `SESSION_SECURE_COOKIE` follows `APP_URL` when it starts with `https://`.
- Session serialization is JSON.
- Session ID is regenerated on login; session is invalidated on logout.

### 2.6 Security headers

`SecurityHeaders` middleware now sends:

- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: SAMEORIGIN`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy: geolocation=(), microphone=(), camera=()`
- `Cross-Origin-Opener-Policy: same-origin`
- `Content-Security-Policy` restricting default, script, style, image, font, connect, frame, base and form sources
- `Strict-Transport-Security` when the request is HTTPS

### 2.7 Payment and email webhooks

- PhonePe webhook validates the `Authorization` header signature.
- Razorpay webhook validates `X-Razorpay-Signature` over the raw request body.
- Resend webhook validates Svix signature headers with a 5-minute timestamp replay window and constant-time comparison.
- Payment status is confirmed with the gateway API before orders are changed; failed, refunded and cancelled payments are never counted as successful revenue in reports.
- Empty gateway keys keep online payment methods disabled; COD remains available.

### 2.8 Customer privacy

- Customers can view only their own account records.
- Private admin notes on enquiries are not rendered in customer account views.
- Customer-facing enquiry views show the customer's own response and status, not internal notes.
- Shop order visibility allows an admin, the signed-in order owner, a signed-in customer with a verified matching email, or the guest session that placed the order.
- Payment pages and receipts are private to the order owner/admin.

### 2.9 Secrets and environment

- `.env` is listed in `.gitignore`; `.env.example` contains blank placeholders for secrets.
- Supabase service-role key is read only server-side from configuration and is never sent to browsers.
- Payment, Resend, database and Supabase credentials are read from environment variables, not hardcoded.
- Admin passwords are not hardcoded in the repository; the admin seeder requires environment values or `admin:create`.

### 2.10 Supabase Row Level Security (RLS)

Supabase is **currently not configured** in this environment: the Supabase URL, anon key, service-role key and admin email are empty, and the site runs on the local database. Therefore Supabase Auth and Supabase RLS are not active and cannot be relied on for access control at this time.

Current protections rely on server-side Laravel authorisation and scoped queries. If the project is moved to Supabase Postgres/Auth:

1. Enable RLS on every application table that is exposed through the Supabase API.
2. Deny direct `anon` and `authenticated` access to tables unless a policy explicitly allows it.
3. Never expose the service-role key to browser code; keep it server-only.
4. Add policies mapping `auth.uid()` to `users.id` for customer-owned rows (addresses, orders, invoices, enquiries) and restrict admin operations to an admin role.
5. Confirm the application's server database role and policies in a staging project before production use.

Until that migration is done, do not expose the Supabase database directly to browsers with the anon key.

## 3. Dependency audit

- **PHP/Composer:** the locked Symfony 8.2 packages were updated from 8.2.1 to 8.2.2 (Laravel 13.47.0) to close the December 2026 Symfony advisories. `composer audit --no-dev` now reports **No security vulnerability advisories found**.
- **JavaScript/npm:** `package-lock.json` (lockfile version 3) is committed. `npm ci --ignore-scripts`, `npm run build` and `npm audit` pass with **0 vulnerabilities**. `package.json` contains only development dependencies and no application runtime packages.

## 4. Verification performed

- Database migrations applied successfully, including the role migration.
- Blade view compilation succeeded.
- Full Laravel test suite passed after the changes (**189 tests, 1,486 assertions**, including the new analytics, enquiry workflow, support and security coverage).
- `composer audit --no-dev` returned no advisories; `npm audit` returned 0 vulnerabilities.

## 5. Residual risks and recommendations

| Risk | Severity | Recommendation |
|---|---|---|
| Admin login is password-only by design | Medium | Use a long unique admin password, rotate it if shared, and consider adding a second factor or IP allow-list for the admin area. |
| Supabase Auth/RLS is not active because Supabase is not configured | Medium (when enabled) | Apply the RLS steps in section 2.10 before using Supabase Postgres/Auth in production. |
| CSP allows `'unsafe-inline'` for existing inline scripts and styles | Low–Medium | Move inline scripts/styles to external files or nonce/hash-based CSP to tighten the policy. |
| HSTS is sent only on HTTPS requests | Low | Terminate TLS at the proxy/load balancer and force HTTPS redirects in production. |
| Email provider is not live; emails are logged only | Low | Configure Resend (or SMTP) and verify the sending domain before relying on enquiry/status emails. Delivery is not claimed until the provider accepts the message. |
| Uploaded enquiry images are stored on the public disk | Low | Keep file validation limited to images; consider private storage or malware scanning if public uploads are expanded. |
| Rate limits are keyed mainly by IP | Low | Monitor abuse and add account/email-based limits or edge protection if traffic grows. |

## 6. Deployment checklist

- Set `APP_ENV=production` and `APP_DEBUG=false`.
- Keep a strong `APP_KEY` and never commit `.env`.
- Serve the site over HTTPS and keep `SESSION_SECURE_COOKIE=true` (or rely on the HTTPS `APP_URL` default).
- Set a strong admin password through `admin:create` or deployment secrets; never reuse a customer password.
- Keep payment and Supabase service keys empty until the merchant/Supabase setup is approved.
- Run `php artisan migrate --force`, `php artisan view:cache` and the test suite during deployment.
- Review the admin audit log periodically for unexpected sign-ins or record changes.
