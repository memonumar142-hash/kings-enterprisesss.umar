# KINGS ENTERPRISES — Business Platform

Laravel application for the Kings Enterprises tailoring and uniform business in Kondhwa Khurd, Pune. It contains the public website, a customer account area and an administration console for orders, measurements, institutions, quotations, invoices, inventory, feedback, notifications, reports and audit logs.

## Stack

- PHP 8.4+ with Laravel 13 (Symfony 8.2 packages require PHP 8.4.1 or newer)
- SQLite by default for local work (`database/database.sqlite`); PostgreSQL (Supabase) in production
- Blade views with plain CSS and JavaScript under `public/assets`
- Node.js 24.x with npm 10+ for the Vite 8 / Tailwind 4 build (`npm ci`, `npm run build`)
- `dompdf/dompdf` for quotation and invoice PDFs (free, bundled through Composer)

No paid API or subscription is required to run the site. Optional PhonePe and Razorpay payment gateways stay disabled while their keys are empty.

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

The seeder creates:

- the administrator from `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` (set both first; no default password is hardcoded)
- website settings, six services, appointment availability and gallery items

To create or reset an administrator without the seeder, run `php artisan admin:create` or use `php artisan tinker` and set `is_admin` and `role` to admin on a user. Passwords are hashed by the `hashed` cast on the `User` model.

## Main areas

| Area | URL | Access |
| --- | --- | --- |
| Public website | `/` | Everyone |
| Booking and quotation forms | `/book-appointment`, `/bulk-quotation` | Everyone, no account needed |
| Customer account | `/account` | Signed-in customers |
| Administration | `/admin` | Users with `is_admin = true` |

Customers register at `/account/register`. When a customer registers or signs in, earlier appointments, enquiries, orders, quotations, invoices and measurements with the same email or phone are linked to the account, but only records with no owner. Records never move between customers.

## Modules

- **Orders** — unique reference, customer and organisation details, category, clothing items, quantity, fabric, instructions, measurement status, administrator-set expected completion date, and the ten-stage workflow (Enquiry Received to Delivered). Status changes notify the linked customer.
- **Measurements** — private records per customer and order. Fields depend on the garment type (`config/kings.php`), so a shirt does not ask for an inseam. History is grouped by customer.
- **Institutions** — schools, hospitals, hotels and corporate organisations, with uniform categories, class groups, student quantities, staff requirements and linked orders, enquiries and quotations.
- **Quotations** — administrator-only builder with item lines, manual unit prices, discount, tax rate, additional charges, validity date, terms and PDF. Totals are recalculated on the server with `QuotationCalculator`.
- **Invoices** — unique numbers, item lines, taxes, discount, amount paid and automatic Unpaid / Partially Paid / Paid status. PDF and print view. Payments are recorded manually.
- **Inventory** — optional fabric lines with low-stock warnings and confirmed stock movements (in, consumption, adjustment). Stock never changes by itself.
- **Feedback** — customers with an order or appointment can submit feedback. Only verified feedback can be approved, and nothing is published automatically. Approved feedback can appear on the home page.
- **Notifications** — in-site notifications for administrators (appointments, enquiries, registrations, feedback, low stock) and for customers (order, appointment, quotation, invoice, feedback updates). Optional email uses `KINGS_EMAIL_NOTIFICATIONS=true`; the mail settings must also be configured.
- **Reports** — date-range totals for enquiries, appointments, orders, revenue, collected and outstanding amounts, category distribution, top services and a monthly table. CSV export.
- **Calendar** — month view of appointments and expected order completion dates.
- **Audit log** — administrator actions with user, time and IP address.
- **Assistant** — rule-based guided conversation for school uniforms, suits, bulk enquiries, order status and contact help. It starts forms and WhatsApp messages but never invents prices, availability or delivery promises.
- **Petrol pump uniforms** — one independent clothing collection per oil company (HPCL, BPCL, IndianOil, MNGL / Maharashtra Natural Gas Limited). Public pages at `/petrol-pump-uniforms`, with search, category filter, empty states and a product detail page with photo gallery, fabric, colours, sizes and a WhatsApp enquiry button. Administrators manage products at `/admin/uniform-collections`. IndianOil is the only display name; the old `/petrol-pump-uniforms/iocl` address redirects to it, so no duplicate company record or label exists.
- **Admin dashboard** — totals for products, clothing categories and each company collection, plus the five most recent products. The admin account is created from `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env`; the password is stored as a hash. Administrators can change their own password at `/admin/profile`.

### Adding petrol pump uniforms

- **Admin sign-in**: open `/admin/login` and enter the administrator password only. No email address is asked. The password is stored as a hash in the `users` table and comes from `ADMIN_PASSWORD` in `.env`. Change it at `/admin/profile` after signing in.

- **Brand logo and model photographs** (files only, no code change):
   - Put the crest at `public/assets/branding/kings-logo.png`. It then appears in the header, homepage and footer. Without the file the site keeps the KE monogram. To use your own picture, replace that file and run `php artisan branding:status`; the pages pick it up on the next reload. Any picture shape works; the site keeps its proportions.
   - Put the HPCL model photographs in `public/assets/collections/HPCL/model/` as `model-01.jpg`, `model-02.jpg`, and so on. The first file is the large picture on the HPCL page; each picture opens in a larger view. BPCL and IndianOil folders are intentionally empty for now.
   - Put the HPCL winter photographs in `public/assets/collections/HPCL/winter/` as `winter-01.jpg`, `winter-02.jpg`, and so on. They show in their own "HPCL winter collection" section on the HPCL page. The section is hidden while the folder is empty.
   - The HPCL page shows the collection description from `config/fuel_companies.php` (`hpcl.intro`), above the product gallery.

1. Open **Admin → Petrol Pump Uniforms → Add product**.
2. Choose the company. The product appears only on that company's page.
3. Add the name, clothing category, description, fabric, colours, sizes and up to 8 photos.
4. Tick **Mark as featured** to highlight the product, and **Show this product on the website** to publish it.

Clothing categories are Shirts, Trousers, T-shirts, Jackets, Uniform sets, Accessories and Other clothing. Company logos live in `public/assets/logos` (`hpcl.svg`, `bpcl.svg`, `indianoil.svg`). Uploaded photos are saved in `public/assets/products/<company>`, so collections stay separate. The first photo becomes the cover photo; more photos appear in the product gallery. Company names, colours and descriptions are in `config/fuel_companies.php`.

## Business rules kept in the code

- Prices, discounts, taxes and additional charges are entered or approved by the administrator. The application never generates amounts.
- Expected completion dates are set by the administrator. The assistant and public pages never promise a date.
- Measurement values are private. Customer views are scoped by `user_id`; another customer's record returns 404.
- Public quotation and invoice links use a random 48-character token and show one document only.
- WhatsApp messages contain the service, organisation and quantity when provided, never measurement values. The customer sends the message.
- Uploaded files are validated by MIME type and size, then stored on the `public` disk.
- Admin routes require the `auth` and `admin` middleware. Guests are sent to `/admin/login`; customers receive 403.

## Database backup and restore

The local database is one SQLite file: `database/database.sqlite`.

Backup:

```bash
# Stop writes while copying, or copy when the site is quiet.
sqlite3 database/database.sqlite ".backup 'storage/app/backups/kings-$(date +%F-%H%M).sqlite'"
```

If `sqlite3` is not installed, copy the file while the application is not writing:

```bash
cp database/database.sqlite storage/app/backups/kings-$(date +%F-%H%M).sqlite
```

Restore:

```bash
# Stop the web server and queue workers first.
cp storage/app/backups/kings-YYYY-MM-DD-HHMM.sqlite database/database.sqlite
php artisan migrate --force
php artisan optimize:clear
```

Notes:

- Keep at least one copy outside the project folder, for example on an encrypted drive or a private backup service.
- Test a restore on a copy before relying on a backup.
- Files uploaded by administrators or customers live in `storage/app/public`. Back up this folder too.
- For MySQL or PostgreSQL deployments, use `mysqldump` or `pg_dump` with the same stop-copy-verify sequence. Update `DB_CONNECTION` and related values in `.env`.

## Tests

```bash
php artisan test
```

The suite covers the original public site and admin flows plus customer registration and record linking, order authorisation, status notifications and audit logs, server-side quotation totals, invoice payment status, garment-specific measurements, feedback moderation, fabric stock limits, reports and CSV export, PDF generation, the guided assistant and contextual WhatsApp links.

## Preview and `APP_URL`

The development preview runs behind a proxy. `AppServiceProvider` forces the configured root URL when the request host is a private IP, so generated links use `APP_URL`. Set `APP_URL` to the public preview address in `.env` when the preview host changes.

## Security checklist for go-live

- Change the seeded administrator password and set a strong `APP_PASSWORD`/database password if not using SQLite.
- Set `APP_ENV=production` and `APP_DEBUG=false`.
- Serve over HTTPS and set `SESSION_SECURE_COOKIE=true`.
- Run `php artisan config:cache` and `php artisan route:cache` after deployment.
- Keep `storage` and `database` outside the public web root, as in the standard Laravel layout.
- Review the audit log after staff changes.

## Supabase (permanent products, pictures and admin sign-in)

The website works without Supabase. Add the keys to switch it on.

1. Create a project at supabase.com, then open **Project Settings → API**.
2. Save these in Freebuff under **Settings → Project settings → Secrets** (or in `.env`):
   - `SUPABASE_URL` — the project URL
   - `SUPABASE_ANON_KEY` — the public anon key
   - `SUPABASE_SERVICE_ROLE_KEY` — the secret service role key. Server only.
   - `SUPABASE_ADMIN_EMAIL` — the email of the administrator account
   - `SUPABASE_BUCKET=kings-enterprises`
3. Create the admin account in **Authentication → Users** with that email and a password.
4. Run `supabase/setup.sql` in the **SQL Editor**. It creates the public bucket,
   the storage policies and the row level security rules.
5. Set `DB_CONNECTION=pgsql` and the database details from
   **Project Settings → Database → Connection pooling** (port 6543).
6. Run `php artisan migrate` against that database.

What the code does:

- **Pictures**: `app/Services/Supabase/StorageClient.php` uploads to
  `kings-enterprises/{company}/products/` or `.../winter-collection/` and saves the
  public URL in `image_path`. Without keys the pictures stay in
  `public/assets/products/{company}` as before.
- **Admin sign-in**: `app/Services/Supabase/AuthClient.php` checks the password with
  Supabase Auth. The administrator email stays on the server, so the page still asks
  for a password only. Without keys the local password hash is used.
- **Products**: `collection` is `regular` or `winter`; `short_description` and
  `specifications` are saved with the product.
- **Security**: row level security lets visitors read active products only. No
  browser can write. Uploads and deletes use the server-side service role key.

### Vercel

Laravel needs PHP. Vercel does not run PHP on its own; the project uses the
community runtime `vercel-php@0.8.0` (PHP 8.4). The locked Symfony 8.2
packages need PHP 8.4.1 or newer. `vercel.json`, `.vercelignore`
and `api/index.php` hold the deployment setup. The Vite build output is not the
site; Laravel serves every page through `api/index.php`.

The Vercel dashboard shows this function as **Node.js 24.x**. That is expected:
`vercel-php` is a Node launcher that starts PHP 8.4 and runs `api/index.php`.
The website is still served by Laravel, not by Node.js.

Vercel project settings:

- Framework Preset: **Other**
- Root Directory: repository root (where `composer.json`, `package.json` and `vercel.json` live)
- Install Command: `npm ci --include=dev` (set in `vercel.json`; `package-lock.json` is committed)
- Build Command: `npm run build` (set in `vercel.json`; Node 24.x from `package.json` engines)
- Output Directory: `public`
- PHP runtime: `vercel-php@0.8.0` in `vercel.json`, which runs Composer for `vendor/`

Add these environment variables in **Vercel → Project → Settings → Environment
Variables** for **Production and Preview** (never commit them):

- `APP_KEY` — **required**. Without it every request returns HTTP 500.
  Use the existing production key if you already set one. If this is the first
  deployment, run `php artisan key:generate --show` and paste the value.
- `APP_URL` — your Vercel address, for example `https://your-project.vercel.app`
- `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT=6543`, `DB_DATABASE=postgres`,
  `DB_USERNAME`, `DB_PASSWORD` and `DB_SSLMODE=require` from Supabase
  (Project Settings → Database → Connection pooling)
- Administrator: set `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` or run
  `php artisan admin:create` after the production migration
- Supabase Storage and Auth: `SUPABASE_URL`, `SUPABASE_ANON_KEY`,
  `SUPABASE_SERVICE_ROLE_KEY` (server only), `SUPABASE_BUCKET=kings-enterprises`,
  `SUPABASE_ADMIN_EMAIL`
- Email: `BUSINESS_EMAIL=naved.kings5154@gmail.com`, plus `RESEND_API_KEY`,
  `MAIL_FROM_ADDRESS` (on a domain verified in Resend) and `RESEND_WEBHOOK_SECRET`
  when live email is needed; without a key, mail is logged only
- Optional payments: `PAYMENT_SANDBOX=true` and the PhonePe or Razorpay keys only
  after the merchant account is approved

Vercel's disk is read-only and temporary, so the local SQLite file cannot be
used there. Use the Supabase PostgreSQL database and run `php artisan migrate
--force` against it from your machine (never run destructive migrations). Use
Supabase Storage for uploads. Do not use `public/assets/products` in production.

`vercel.json` sets `APP_CONFIG_CACHE`, `APP_PACKAGES_CACHE`, `APP_SERVICES_CACHE`,
`APP_ROUTES_CACHE`, `VIEW_COMPILED_PATH` and logs to `/tmp` or stderr, so Laravel
does not write to the read-only deployment folder. It also sets
`TRUSTED_PROXIES=*` and `SESSION_SECURE_COOKIE=true` so Laravel uses the HTTPS
address and secure cookies behind the Vercel proxy.

#### HTTP 500 troubleshooting

A 500 on `GET /` with a stack trace that mentions `MissingAppKeyException`,
`ResponseFactory` and `Redirector` means `APP_KEY` is missing or invalid in the
Vercel environment. The encryption error happens first; the response factory and
redirect errors are secondary failures while Laravel tries to render the 500
page. Add `APP_KEY` to **Production and Preview**, then redeploy.

If `APP_KEY` is set, check the database variables. Without `DB_CONNECTION=pgsql`
and the `DB_*` values, Laravel falls back to SQLite and fails because Vercel has
no writable local database file. Add the database variables, then run
`php artisan migrate --force` from your machine against Supabase.

`api/index.php` now checks `APP_KEY` and the database configuration before
Laravel boots. If one is missing, it returns a clear configuration message and
writes the exact missing variable name to the Vercel runtime log.

Run the deployment check before you push:

```bash
php artisan kings:deploy-check
```

This checks PHP and extensions, `APP_KEY`, environment settings, writable view
and cache paths, the database connection and required tables, and the
`vercel.json` runtime settings. It does not change any data.

## Render (Docker)

The project includes a production Docker image for Render:

- `Dockerfile` — Node 24 builds the Vite assets, Composer installs production dependencies, and FrankenPHP (PHP 8.4 with Caddy) serves `public/`.
- `Caddyfile` — listens on `0.0.0.0` using Render's `PORT` value (default `10000`) and uses `/app/public` as the web root.
- `docker-entrypoint.sh` — checks that `storage`, `bootstrap/cache` and `APP_KEY` are ready, then links `public/storage` and starts the server as `www-data`.
- `setcap -r /usr/local/bin/frankenphp` removes the binary capabilities before startup. Render blocks them, and the server uses port `10000`, which needs no capability.
- `.dockerignore` — keeps `.env`, local databases, `vendor`, `node_modules`, tests and local build files out of the image.

Render setup (one click, free plan):

1. Open <https://render.com/deploy?repo=https://github.com/memonumar142-hash/kings-enterprisesss.umar> and sign in to Render (free, no card).
2. Render reads `render.yaml`, creates the free Docker web service and a free Postgres database, then deploys.
3. After the first deploy, `render-init.sh` runs `php artisan migrate --force` once.
4. Open the service URL, for example `https://kings-enterprises.onrender.com`.

Free plan limits: the service sleeps after 15 minutes without traffic and wakes in about one minute. Free Render Postgres expires 30 days after creation, so move the data to Supabase PostgreSQL before day 30 and change the `DB_*` values in the Render dashboard. Uploaded files need Supabase Storage, because the container disk is temporary.

Manual Render setup:

1. In Render, create a **Web Service** from this repository.
2. Choose **Docker** as the runtime and set the Dockerfile path to `./Dockerfile`.
3. Set the health check path to `/up`.
4. Add environment variables for **Production**:
   - `APP_KEY` — required. Use the existing production key, or run `php artisan key:generate --show` and paste the value.
   - `APP_URL` — your Render URL, for example `https://your-service.onrender.com`.
   - `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` and `DB_SSLMODE=require` from Supabase PostgreSQL or Render PostgreSQL. Render's external URL can alternatively be supplied as `DB_URL`.
   - Optional: `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`, Supabase Storage/Auth keys, Resend email keys and payment keys as described above.
   - `APP_ENV=production` and `APP_DEBUG=false` are set by the Dockerfile. Override them only when needed.
5. Let the first deploy finish, then open the Render **Shell** and run `php artisan migrate --force` once. Migrations do not run automatically at container start and do not delete existing data.
6. Check `php artisan kings:deploy-check` in the Shell if a page returns HTTP 500.

The container listens on `$PORT` (Render sets this automatically), binds all interfaces, and trusts Render's proxy headers through `TRUSTED_PROXIES=*`. Render's container filesystem is temporary: uploaded files need Supabase Storage, or a persistent disk attached at `/app/storage`. The database must be external (Supabase or Render PostgreSQL) so records survive redeploys.

Test the image locally when Docker is installed:

```bash
docker build -t kings-enterprises .
docker run --rm -p 10000:10000 -e PORT=10000 -e APP_KEY=base64:your_key_here kings-enterprises
```

The existing Vercel files (`vercel.json`, `api/index.php`, `.vercelignore`) stay in the repository and are not changed by the Docker setup.

## GitHub

The website is one Git repository. To publish a change:

```bash
bash publish.sh "What changed"
```

The first run creates `kings-enterprises` on GitHub and uploads every file.
Later runs push to the same repository; no second repository is made.

The token comes from the `GITHUB_TOKEN` secret. It is used for one push and is
never saved in the project.

Not uploaded on purpose:

- `.env` — it holds your admin password and the database path.
- `database/database.sqlite` — it holds customer appointments and messages.
- `vendor/` and `node_modules/` — they are rebuilt with Composer and npm.
