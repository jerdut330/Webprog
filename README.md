# Offcut

Offcut is a campus giveaway board for design and architecture students at BINUS University Alam Sutera. Students post leftover project materials, find pieces that fit their next project by size, hand them over on campus with a pickup PIN, and show what they made from them.

**Live demo:** https://offcut-binus.vercel.app

## The problem

Every studio project leaves offcuts: plywood, acrylic, foam board, cardboard and fabric pieces that are too good to throw away. At the same time the next class buys the same sheets again, because there is no easy way to find out who has spare material, what size it is, or how to pick it up. Group chats get lost and nobody knows the measurements.

Offcut solves this for one campus, so every handover is a short walk:

- **Givers** are students with leftover material. They post it with photos, size and a pickup spot, choose one request, and confirm the handover with a PIN.
- **Receivers** are students who need material. They search by size, send a request saying what they will make, and pick it up on campus.
- **Admins** are faculty moderators. They review reported items, hide bad listings, block and unblock accounts and manage categories.

## Features

- **Accounts:** register, log in, log out and reset the password (Laravel UI), optional Login with GitHub (Socialite), profile with faculty and major.
- **Offer an item (CRUD):** create, edit and delete your own items with up to two photos, material, size, quantity, condition and pickup spot. Other students' items are read-only.
- **Size Finder:** search by keyword, category, material and condition, and by minimum width and height (checked in both orientations) and exact thickness.
- **Request and pickup PIN:** request an item with a message, the owner accepts one request (the others are rejected), the receiver shows a 4-digit PIN at pickup and the owner confirms the handover.
- **Eco Points and Leaderboard:** points for giving, receiving and posting a Remade project, plus kg of material saved per student and faculty.
- **Remade Gallery:** receivers publish what they built (CRUD) and can pass on leftovers again, forming a reuse chain.
- **Dashboard and notifications:** your items, incoming and sent requests with filters, and database notifications.
- **Admin:** reports, block and unblock accounts, categories, protected by the `auth` and `admin` middleware.

## Test accounts

Every demo account uses the password `OffcutDemo2026!`. They work on the live demo and on a local copy after `php artisan migrate --seed`.

| Role | Email |
| --- | --- |
| Normal user (ready-made, every Dashboard section filled) | `jeri@offcut.example` |
| Admin | `admin@offcut.example` |
| Other students for the walkthrough | `maya@offcut.example`, `rafi@offcut.example`, `sinta@offcut.example` |

## Where it runs

| | Local (development) | Live demo (production) |
| --- | --- | --- |
| Database | MySQL in XAMPP | Supabase PostgreSQL (Mumbai) |
| Photos | `storage/app/public` with `php artisan storage:link` | Supabase Storage buckets |
| Web server | `php artisan serve` | Vercel container (`Dockerfile.vercel`, `deploy/vercel/`) |

The Vercel settings are listed in `deploy/vercel/env.example`. Passwords and keys are kept in the Vercel dashboard, never in the repository.

## Run locally on Windows with XAMPP

You need XAMPP with PHP 8.2–8.4 and MySQL or MariaDB, Composer 2, and Node.js 22 with npm. Run the commands below in PowerShell from the repository root. If PHP is missing from your PATH, add your XAMPP PHP directory for this session.

```powershell
$env:Path = "C:\xampp\php;$env:Path"
php --version
php -m
composer --version
node --version
npm.cmd --version
```

In XAMPP Control Panel, start **MySQL**. Create a local demo database. Adjust the XAMPP path and port if your setup differs. Add `-p` to the MySQL command if your local account uses a password.

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' -h 127.0.0.1 -P 3306 -u root -e 'CREATE DATABASE IF NOT EXISTS offcut CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
composer install
php artisan key:generate
```

Copy `.env.example` and generate the key only for a fresh checkout. Set these values in `.env` to match your local database connection.

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8000
APP_TIMEZONE=Asia/Jakarta
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=offcut
DB_USERNAME=root
DB_PASSWORD=
MAIL_MAILER=log
```

```powershell
php artisan migrate --seed
php artisan storage:link
npm.cmd ci
npm.cmd run build
php artisan serve --host=127.0.0.1 --port=8000
```

Open [Offcut](http://127.0.0.1:8000). Artisan serves the app directly, so you only need to start MySQL in XAMPP. If you change frontend files during development, run `npm.cmd run dev` in a second terminal for live updates.

For two 2 MB photo uploads in one form, set `upload_max_filesize` to at least `2M` and `post_max_size` to at least `8M` in the `php.ini` used by your server. Restart Artisan or Apache after editing that file.

If the browser shows missing photos, confirm that `public/storage` links to `storage/app/public` and that `storage/app/public/demo` contains the seed photos. If you try **Forgot Your Password?**, open the reset link from `storage/logs/laravel.log`. The demo mailer writes messages to that local file.

Run the Pest HTTP tests with `php artisan test`. The tests use SQLite in memory, so enable `pdo_sqlite` in the PHP configuration reported by `php --ini` if the driver is missing. The local app uses `pdo_mysql`. Restart the server after editing the PHP configuration used by the command line.

## Language and Login with GitHub

**English only.** Offcut is shown in English. All text still goes through Laravel localization: header text uses `__('nav.key')` from `lang/en/nav.php`, page text uses `__('…')` with English strings as keys, and validation messages come from `lang/en/validation.php`. `APP_LOCALE=en` in `.env` sets the language. Category and material names are data typed by the Admin, so they stay as entered.

**Login with GitHub.** The button appears on the sign-in and register pages once GitHub is configured:

1. On GitHub open **Settings → Developer settings → OAuth Apps → New OAuth App**. Use `http://127.0.0.1:8000` as the homepage URL and `http://127.0.0.1:8000/auth/github/callback` as the callback URL.
2. Copy the Client ID and a new client secret into `GITHUB_CLIENT_ID` and `GITHUB_CLIENT_SECRET` in `.env`, then run `php artisan config:clear`.

A returning student is signed in directly, and an account with the same email is linked to GitHub. A new student finishes signing up with faculty and major first, because the leaderboard needs them. Their GitHub details wait in the session until then.

| Course session | Where it is in Offcut |
| --- | --- |
| 8 · Forms, validation, CRUD | Item, Remade Post and profile forms (`PublishItemRequest`, `$request->validate()`), Item CRUD |
| 9 · Collections | Dashboard **My materials by family** (`groupBy`, `map`, `sum`, `sortByDesc` in `DashboardController`), Dashboard request filters (`when`, `where`, `countBy`), Remade Gallery `pluck`/`unique` |
| 10 · Localization | `__()` in every view, `lang/en/nav.php`, `lang/en/validation.php`, `APP_LOCALE=en` |
| 11 · Session and middleware | Flash `status` messages, `RejectBlockedAccounts`, GitHub sign-up data in the session |
| 12 · Authentication | Laravel UI login, register and password reset, `auth` middleware, Login with GitHub (Socialite) |

## Presentation walkthrough

The seed includes 10 Students, one Admin, a ready-made test account, 37 photographed Items, a completed two-handover Reuse Chain and four Remade posts. Every demo account uses the password `OffcutDemo2026!`. The `offcut.example` addresses and the sample WhatsApp numbers are for the demo.

| Role in the walkthrough | Account |
| --- | --- |
| Maya, the original Owner | `maya@offcut.example` |
| Rafi, the first Receiver | `rafi@offcut.example` |
| Sinta, the second Requester and later Receiver | `sinta@offcut.example` |
| Moderation | `admin@offcut.example` |
| Ready-made test account: every Dashboard section filled, top of the Leaderboard | `jeri@offcut.example` |

1. **Find a fit.** Open the [Size Finder with the demo search](http://127.0.0.1:8000/items?q=canopy&width=30&height=20&thickness=3), or enter `canopy`, minimum width `30` cm, minimum height `20` cm and exact thickness `3` mm. Open **Clear acrylic canopy sheets**. The 20 × 35 cm sheets show **Fits when rotated**.
2. **Compare Requests.** Sign in as Rafi and request the acrylic with the message “I’ll build a translucent roof for my studio model.” Sign out or use a separate browser profile and sign in as Sinta. Request it with “I’ll make glazing panels for my exhibition model.” As Maya, open **Dashboard → Incoming Requests** and accept Rafi’s Request. Show Sinta’s rejected Request and Rafi’s acceptance in their accounts.
3. **Confirm pickup.** In Rafi’s **My Requests**, open the reservation to show the Pickup PIN and private WhatsApp link. Leave the sample WhatsApp link unopened. Give the PIN to Maya, enter it in her **Incoming Requests**, and select **Confirm handover**. Show **Given** on the Item and open the homepage or Leaderboard to check the new totals. The fresh seed starts with 9 Handovers and about 9.14 kg Materials Saved. This pickup brings the totals to 10 Handovers and about 10.38 kg.
4. **Publish a project.** As Rafi, open **My Remade Posts → Publish a Remade Post**. Use the title **Studio canopy model**, a caption such as “Acrylic sheets from Maya form the roof of my studio model,” and select **Clear acrylic canopy sheets** as the source. Upload a model photo. `database/seeders/photos/model.jpg` is available for practice.
5. **Pass on leftovers.** In Rafi’s **Received Items**, select **Give Away Leftovers** for the acrylic. Name the new Item **Canopy acrylic offcuts**, set 10 × 20 cm at 3 mm, quantity 2, condition **Scraps**, and a Pickup Spot such as **Library entrance**. Upload a photo such as `database/seeders/photos/acrylic.jpg`. As Sinta, request the offcuts. As Rafi, accept and verify the Pickup PIN shared by Sinta. The totals become 11 Handovers and about 10.38 kg saved. Open **Studio canopy model** in the Remade Gallery and follow its Reuse Chain to both Items.
6. **Show the prepared example.** The Remade Gallery includes **Daylight pavilion**, **Clear acrylic stool** and **Campus massing model** if time is short. Its Reuse Chain links **Plywood model bases** and **Plywood base offcuts**, with both Handovers already verified. For the moderation demo, report an Available Item as a Student, then sign in as the Admin to review and hide it. Confirm that the Item disappears from guest search.

Rehearsing the walkthrough changes its starting state. To rehearse from scratch, create a new empty database dedicated to the rehearsal, point `DB_DATABASE` at it, and rerun `php artisan migrate --seed`.

Rehearse on a local database, not on the live app: the live demo data is seeded only once, so a rehearsal there changes the totals for good.

## Hosting (Vercel + Supabase)

Vercel deploys the `deploy` branch. The demo seeder only runs in `local` and `testing` unless `OFFCUT_DEMO_DATA=true` is set.

1. In Supabase, create a project, enable Storage's S3 connection and create an access key, and create the `offcut-public` and `offcut-private` buckets.
2. In the Vercel project, add the environment variables listed in `deploy/vercel/env.example` (database session pooler, `SESSION_DRIVER=database`, the Supabase Storage keys).
3. For the first deploy set `OFFCUT_MIGRATE_ON_START=true`, `OFFCUT_DEMO_DATA=true` and `OFFCUT_DEMO_PASSWORD`. On start-up `deploy/vercel/start.sh` runs `php artisan offcut:deploy-setup`, which migrates and seeds once, using a Postgres lock so parallel containers take turns. The seeder skips itself if the demo Admin already exists.
4. For Login with GitHub, register a separate OAuth App whose callback is `https://<your-app>.vercel.app/auth/github/callback`, then set `GITHUB_CLIENT_ID`, `GITHUB_CLIENT_SECRET` and `GITHUB_REDIRECT_URI` in Vercel. Without them the GitHub button stays hidden.
