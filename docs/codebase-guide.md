# Offcut codebase guide

This guide explains how the Offcut app is built and how its main features work, file by file. Every claim comes from the source at commit `9e0f777`, cross-checked against the Understand Anything knowledge graph in `.ua/` (168 files, 276 nodes, 473 edges). Where the code alone cannot settle a question, the text says **unverified**.

## 0. How to read this guide

| If you are… | Read |
| --- | --- |
| New to the project, or not a developer | Section 1, the plain-English box at the top of each flow in section 3, section 4 and the glossary in section 7 |
| A developer joining the project | Everything, in order |
| Reviewing risk before a demo or release | Section 5 |

Product words such as *Item*, *Reservation* or *Pickup PIN* have exact meanings defined in [GLOSSARY.md](../GLOSSARY.md). Section 7 explains the *technical* words.

---

## 1. One-page overview

**What Offcut does.** Architecture, design and other creative students at BINUS University Alam Sutera end their projects with leftover plywood, acrylic, foam board and similar materials. Offcut is a free giveaway board for those leftovers:

1. A student **lists** an Item with photos, its material and its size.
2. Another student **requests** it and explains what they will make.
3. The owner **accepts** one request. The app gives the requester a 4-digit **Pickup PIN**.
4. They meet on campus. The requester tells the owner the PIN, the owner types it in, and the **Handover** is recorded.
5. Both earn **Eco Points**. The receiver can then post a photo story of what they made (a **Remade Post**) or give away what is left (a **Leftover Item**).
6. A public **Leaderboard** ranks students and faculties by points and kilograms of material saved.

Admins can review reports about Items, hide Items, manage Categories and block accounts.

**Tech stack.**

| Part | Technology | Where |
| --- | --- | --- |
| Server framework | Laravel 11 on PHP 8.2+ | [composer.json](../composer.json) |
| Pages | Blade templates rendered on the server, Bootstrap 5, a little vanilla JS, built with Vite | `resources/`, [vite.config.js](../vite.config.js) |
| Sign-in | Laravel UI (email and password) plus Laravel Socialite ("Login with GitHub") | `app/Http/Controllers/Auth/` |
| Database | MySQL/MariaDB locally (XAMPP); Postgres on Supabase in the Vercel deploy; SQLite in memory for tests | [.env.example](../.env.example), [phpunit.xml](../phpunit.xml), [Dockerfile.vercel](../Dockerfile.vercel) |
| File storage | Local disk, or Supabase Storage through the S3 driver when `OFFCUT_STORAGE=supabase` | [config/filesystems.php](../config/filesystems.php) |
| Tests | Pest feature tests | `tests/Feature/` |
| Hosting | A Vercel container running FrankenPHP ([Dockerfile.vercel](../Dockerfile.vercel)), or alwaysdata as described in the README. Which one serves the live demo is **unverified**. | `deploy/vercel/` |

There is **no JSON API and no single-page front end**. Every page is HTML made on the server. "Frontend" here means Blade views; "backend" means routes, controllers and models in the same Laravel app.

**How the pieces connect.**

```mermaid
flowchart LR
    Browser["Student's browser"]
    subgraph Laravel["Laravel app (one PHP process)"]
        direction TB
        Routes["routes/web.php"]
        MW["Middleware<br/>auth · admin · RejectBlockedAccounts"]
        Ctl["Controllers<br/>app/Http/Controllers"]
        Dom["Models, Policies, Actions<br/>app/Models · app/Policies · app/Actions"]
        Views["Blade views<br/>resources/views"]
        Routes --> MW --> Ctl
        Ctl --> Dom
        Ctl --> Views
    end
    DB[("Database<br/>MySQL locally · Postgres on Supabase")]
    Files[("Photo storage<br/>storage/app · Supabase buckets")]
    GitHub["GitHub OAuth"]
    Mail["Mail<br/>log file by default"]

    Browser -- "HTTP request" --> Routes
    Views -- "HTML page" --> Browser
    Dom --> DB
    Dom --> Files
    Ctl -. "Login with GitHub" .-> GitHub
    Ctl -. "password reset link" .-> Mail
```

---

## 2. Architecture by layer

The knowledge graph sorts the 168 files into 8 layers. The import edges all point one way: routes → controllers → models → enums. Tests, seeders and factories also point at the models.

```mermaid
flowchart TB
    UI["UI layer · 48 files<br/>resources/views, css, js, lang/en"]
    HTTP["HTTP layer · 23 files<br/>routes/web.php, app/Http, bootstrap/app.php"]
    DOM["Domain layer · 23 files<br/>Models, Enums, Policies, Actions, Queries, Notifications"]
    DATA["Data layer · 19 files<br/>migrations, factories, seeders"]
    CFG["Configuration · 20 files<br/>config/*, composer.json, routes/console.php"]
    INFRA["Infrastructure · 7 files<br/>Dockerfile.vercel, deploy/vercel/*"]
    TEST["Tests · 14 files<br/>tests/Feature/*"]
    HTTP --> UI
    HTTP --> DOM
    DOM --> DATA
    TEST --> DOM
    TEST --> HTTP
    CFG -.-> HTTP
    INFRA -.-> CFG
```

### 2.1 UI layer: what the student sees

| File or folder | Role |
| --- | --- |
| [resources/views/layouts/app.blade.php](../resources/views/layouts/app.blade.php) | The shared page frame: header, navigation, flash messages and the `@vite` CSS/JS include. Every page extends it except the admin pages, which use [admin/layout.blade.php](../resources/views/admin/layout.blade.php). That layout in turn extends `layouts/app`. |
| `resources/views/items/` | Browse page with the Size Finder (`index`), Item page (`show`), publish/edit form (`form`), card partial (`card`) |
| `resources/views/exchange/` | Dashboard, the request panel on an Item page (`item`), request rows, notifications and the bell icon |
| `resources/views/projects/`, `reuse/` | Remade Gallery, Remade Post page and form, reuse panels on the dashboard and Item page |
| `resources/views/leaderboard/`, `impact/`, `profiles/` | Leaderboard, impact stats, public student profile, profile edit form |
| `resources/views/admin/` | Reports queue, users list, Category CRUD |
| `resources/views/auth/` | Login, register, password reset, the GitHub button and the GitHub finish-signup form |
| `resources/views/components/` | Small reusable pieces: `photo-carousel`, `impact-stat`, `kilograms` |
| [resources/js/app.js](../resources/js/app.js), [resources/css/app.css](../resources/css/app.css) | The light/dark theme switch (`applyTheme`, `savedTheme`) and the site styles (about 2,200 lines) |
| `lang/en/*.php` | Every piece of UI text goes through `__()`. The site is English only. |

### 2.2 HTTP layer: the front door

| File | Role |
| --- | --- |
| [public/index.php](../public/index.php) | The single entry point for every web request. It loads `bootstrap/app.php`. |
| [bootstrap/app.php](../bootstrap/app.php) | Wires the app together: registers the routes, names `CekAdmin` as the `admin` middleware, adds `RejectBlockedAccounts` to every web request, trusts all proxies (for Vercel), and never flashes `pickup_pin` back into a form |
| [routes/web.php](../routes/web.php) | The URL map, grouped into Accounts, Catalog, Exchange, Moderation, Public pages and Reuse |
| [app/Http/Middleware/CekAdmin.php](../app/Http/Middleware/CekAdmin.php) | Returns 403 unless the user passes the `moderate` gate: an admin who is not blocked |
| [app/Http/Middleware/RejectBlockedAccounts.php](../app/Http/Middleware/RejectBlockedAccounts.php) | Logs out a blocked user on their next request and returns 403 |
| [app/Http/Requests/PublishItemRequest.php](../app/Http/Requests/PublishItemRequest.php) | Validates the Item form: dimensions, up to 5 photos of at most 2 MB each, photos required for "scraps" and for leftovers, WhatsApp number required |
| `app/Http/Controllers/*` | One controller per feature: `ItemController`, `ItemRequestController`, `RemadePostController`, `DashboardController`, `ProfileController`, `LeaderboardController`, `HomeController`, `ItemReportController`, plus `Admin/*` and `Auth/*` |

Controllers here are thin on purpose. They validate input, check permission with `Gate::authorize(...)`, call one model method, and redirect with a flash message.

### 2.3 Domain layer: the business rules

This is where the real logic lives.

| File | What it owns |
| --- | --- |
| [app/Models/Item.php](../app/Models/Item.php) | A listing. Estimated weight (`calculateEstimatedWeight`), the browse filters and Size Finder (`scopeFilter`), `publish`, `updateListing`, `remove`, `sendRequest`, `report`, and the expiry check (`effectiveStatus`) |
| [app/Models/ItemRequest.php](../app/Models/ItemRequest.php) | One request and its life cycle: `accept`, `reject`, `withdraw`, `cancel`, `sendReminder`, `issuePin`. `lockForChange` takes database row locks so two clicks at once cannot both succeed. |
| [app/Actions/CompleteHandover.php](../app/Actions/CompleteHandover.php) | Checks the Pickup PIN (5 wrong tries lock it for 10 minutes), marks the Item *Given*, and writes the Eco Points |
| [app/Actions/OrderedPhotos.php](../app/Actions/OrderedPhotos.php) | Saves uploaded photos in order inside a database transaction. If the transaction fails, it deletes the files it just wrote. |
| [app/Models/RemadePost.php](../app/Models/RemadePost.php) | `publish` (+15 points, with a `submission_key` that blocks double posting), `updatePost`, `remove` (−15 points). Uses soft deletes. |
| [app/Models/ItemReport.php](../app/Models/ItemReport.php) | `markReviewed`. When the admin chooses to hide an Item, its photos move from public storage to private `hidden-items/`, and are moved back if anything fails. |
| [app/Models/User.php](../app/Models/User.php) | `updateProfile` (avatar file handling and the WhatsApp rule) and `hasOutstandingItems` |
| [app/Queries/CommunityImpact.php](../app/Queries/CommunityImpact.php) | All the SQL for campus, student and faculty totals behind the home page, profiles and leaderboard |
| `app/Policies/*` | Who may do what. `ItemPolicy` covers view, create, update/delete and request. `ItemRequestPolicy` covers accept, reject, withdraw, cancel, remind, verify and viewPickup. `RemadePostPolicy` limits edits to the author. |
| `app/Enums/*` | Fixed value lists: `ItemStatus`, `RequestStatus`, `ItemCondition` and `ItemReportReason` |
| [app/Notifications/ExchangeNotice.php](../app/Notifications/ExchangeNotice.php) | The only notification type. Stored in the `notifications` table, with no e-mail or push. |
| [app/Providers/AppServiceProvider.php](../app/Providers/AppServiceProvider.php) | Defines the `moderate` gate and sets pagination to Bootstrap 5 style |

### 2.4 Data layer: the tables

```mermaid
erDiagram
    FACULTIES ||--o{ USERS : "has"
    CATEGORIES ||--o{ MATERIALS : "groups"
    MATERIALS ||--o{ ITEMS : "made of"
    USERS ||--o{ ITEMS : "owns (owner_id)"
    USERS |o--o{ ITEMS : "receives (receiver_id)"
    ITEMS |o--o{ ITEMS : "leftover of (source_item_id)"
    ITEMS ||--o{ ITEM_PHOTOS : "has"
    ITEMS ||--o{ ITEM_REQUESTS : "receives"
    USERS ||--o{ ITEM_REQUESTS : "makes (requester_id)"
    ITEMS |o--o{ ITEM_REPORTS : "is reported in"
    USERS ||--o{ ITEM_REPORTS : "files"
    USERS ||--o{ POINT_ENTRIES : "earns"
    USERS ||--o{ REMADE_POSTS : "authors"
    REMADE_POSTS ||--o{ REMADE_POST_PHOTOS : "has"
    REMADE_POSTS }o--o{ ITEMS : "item_remade_post"
    USERS ||--o{ NOTIFICATIONS : "gets"
```

- **Migrations** in `database/migrations/` create the tables. `2026_12_14_000100_create_catalog_tables.php` holds the core catalogue. The later files add the reservation, cancellation, reminder and PIN-lockout columns to `item_requests`, then Remade Posts, Item Reports, and `users.github_id`.
- **`point_entries` is a ledger.** Points are never stored as a running total. A student's points are always `SUM(points)` over their rows, and removing a Remade Post adds a −15 row instead of deleting the +15 one.
- **Seeders.** [CatalogSeeder](../database/seeders/CatalogSeeder.php) fills Categories and Materials, with each material's density. [DatabaseSeeder](../database/seeders/DatabaseSeeder.php) adds three faculties, then runs [DemoSeeder](../database/seeders/DemoSeeder.php) only in `local`/`testing` or when `OFFCUT_DEMO_DATA=true`. DemoSeeder does nothing if the demo admin already exists, so running it twice is safe.

### 2.5 Configuration and infrastructure

| File | Role |
| --- | --- |
| [config/offcut.php](../config/offcut.php) | Campus name, the demo-data switch and the demo password |
| [config/filesystems.php](../config/filesystems.php) | Points the `local` and `public` disks at Supabase buckets when `OFFCUT_STORAGE=supabase`. App code never changes; it always uses the disk names. |
| [config/services.php](../config/services.php) | GitHub OAuth credentials. The button only shows once they are set. |
| [Dockerfile.vercel](../Dockerfile.vercel) | Two stages: Node builds the Vite assets, then a PHP 8.4 + FrankenPHP image runs the app |
| [deploy/vercel/start.sh](../deploy/vercel/start.sh) | On container start: optionally runs `offcut:deploy-setup`, then `php artisan optimize`, then starts FrankenPHP |
| [routes/console.php](../routes/console.php) | Defines `offcut:deploy-setup`: migrate and seed under Postgres advisory lock 42, so containers starting together take turns |

---

## 3. Main user flows

Each flow opens with a plain-English summary, followed by the path through the code.

### 3.1 Sign up and sign in

> **In plain English:** You can register with email and password, or click "Login with GitHub". New GitHub users must still choose their faculty and major, because the leaderboard groups students by faculty. Blocked accounts cannot sign in either way.

**Email and password** use Laravel UI's built-in controllers:
- [RegisterController](../app/Http/Controllers/Auth/RegisterController.php) adds `faculty_id` and `major` to the form and sends the new student to their profile page to add a WhatsApp number.
- [LoginController](../app/Http/Controllers/Auth/LoginController.php) adds `is_blocked = false` to the login credentials, so a blocked account simply fails to log in.
- Password hashing comes from the `'password' => 'hashed'` cast on `User`.

**GitHub login** ([GitHubController](../app/Http/Controllers/Auth/GitHubController.php)):

```mermaid
sequenceDiagram
    actor S as Student
    participant App as Offcut
    participant GH as GitHub
    S->>App: GET /auth/github/redirect
    App->>GH: redirect to GitHub authorize page
    GH->>App: GET /auth/github/callback (with code)
    App->>GH: exchange code for profile (Socialite)
    alt user found by github_id or same email
        App->>App: blocked? → back to login with error
        App->>App: save github_id, log in, new session
        App-->>S: redirect home
    else new student
        App->>App: keep id, name, email in session "github_signup"
        App-->>S: show finish-signup form
        S->>App: POST /auth/github/complete (faculty, major)
        App->>App: create User, log in
        App-->>S: redirect to profile edit
    end
```

Every later request passes through `RejectBlockedAccounts`, so an account blocked mid-session is logged out on its next click.

### 3.2 Publish an Item

> **In plain English:** You fill in what the material is, its size and its condition, and add photos. You must have a WhatsApp number on your profile so the receiver can reach you. The app estimates the weight from size × thickness × material density × quantity.

1. `GET /items/create` → [ItemController::create](../app/Http/Controllers/ItemController.php) checks `ItemPolicy::create` (not blocked) and shows `items/form`. The form includes a small inline script that previews the estimated weight.
2. `POST /items` → [PublishItemRequest](../app/Http/Requests/PublishItemRequest.php) validates the form. Its `after()` hook rejects the form if the user has no WhatsApp number.
3. [Item::publish](../app/Models/Item.php) opens an `OrderedPhotos` transaction. It locks the owner's row and checks the WhatsApp number again, so it cannot be removed mid-publish. It then fills the Item, sets `estimated_weight = (w/100)·(h/100)·(t/1000)·density·quantity` and status *Available*, and saves the photos in order.
4. Redirect to the Item page with "Your item is now available."

The weight formula assumes width and height are in centimetres, thickness in millimetres and density in kg/m³, which matches [ADR 0002](adr/0002-use-one-usable-rectangle-per-item.md) and [ADR 0003](adr/0003-use-estimated-weight-for-impact-and-scoring.md). Editing is allowed only while the Item is *Available* or *Expired* and has no active requests ([ADR 0004](adr/0004-keep-item-details-fixed-during-requests.md)). Saving an edit puts the Item back to *Available*.

### 3.3 Browse and the Size Finder

> **In plain English:** Search by keyword, category, material, condition or status. Enter the minimum width and height you need, and Offcut also shows pieces that fit when turned 90°.

`GET /items` → [ItemController::index](../app/Http/Controllers/ItemController.php) validates every filter, then calls `Item::filter()`. Each filled box adds one `WHERE`:
- **Size Finder:** `(width ≥ W and height ≥ H) OR (height ≥ W and width ≥ H)`
- **Thickness:** must match exactly
- **Default status:** *Available* (not hidden, and the deadline not passed)

Results come 12 to a page.

### 3.4 The exchange: request → reserve → handover

> **In plain English:** Several students can ask for the same Item. When the owner picks one, everyone else is turned down automatically and the Item is *Reserved*. The chosen student sees a 4-digit PIN. At the meet-up they tell the owner the PIN, the owner types it in, and the Item is *Given*. Either side can cancel before then, with a reason, and the Item goes back on the board.

```mermaid
stateDiagram-v2
    [*] --> Pending: requester sends request + message
    Pending --> Withdrawn: requester withdraws
    Pending --> Rejected: owner rejects, or accepts someone else
    Pending --> Accepted: owner accepts (Item Reserved, PIN issued)
    Accepted --> Cancelled: either side cancels with a reason (Item Available or Expired)
    Accepted --> Completed: owner enters correct PIN (Item Given, points awarded)
    Withdrawn --> [*]
    Rejected --> [*]
    Cancelled --> [*]
    Completed --> [*]
```

Each arrow is one route in [ItemRequestController](../app/Http/Controllers/ItemRequestController.php), and each calls a method on [ItemRequest](../app/Models/ItemRequest.php):

| Step | Route | What the code does |
| --- | --- | --- |
| Request | `POST /items/{item}/requests` | Message of 10–500 characters, and asking for only part of the Item (`quantity`) is refused ([ADR 0001](adr/0001-one-receiver-per-item.md)). `Item::sendRequest` locks the Item, checks `ItemPolicy::request` again, creates the request and notifies the owner. |
| Accept | `POST /requests/{id}/accept` | `lockForChange('accept')` locks the Item row, then the request row. The request becomes *Accepted*, `issuePin()` picks a random 4-digit PIN not used before on this Item, the Item becomes *Reserved*, and every other pending request becomes *Rejected* with a notification. |
| Reject / Withdraw | `…/reject`, `…/withdraw` | Only for *Pending*. Reject notifies the requester. |
| Cancel | `…/cancel` | Needs one of six reasons. The PIN is cleared, and the Item goes back to *Available*, or straight to *Expired* if the deadline has passed. Both sides are notified. |
| Remind | `…/remind` | Sends the other person a notice, at most once per 24 hours per reservation |
| Verify | `…/verify` | [CompleteHandover](../app/Actions/CompleteHandover.php), described below |

**The handover** ([ADR 0005](adr/0005-require-both-parties-to-confirm-handover.md)):

```mermaid
sequenceDiagram
    actor O as Owner
    actor R as Receiver
    participant C as ItemRequestController::verify
    participant H as CompleteHandover
    participant DB as Database
    R->>O: says the 4-digit PIN in person
    O->>C: POST /requests/{id}/verify (pickup_pin)
    C->>C: validate exactly 4 digits
    C->>H: handle(owner, request, pin)
    H->>DB: lock Item row, then request row
    alt locked out (5 wrong tries)
        H-->>O: 429 Too Many Requests, wait up to 10 min
    else PIN wrong
        H->>DB: count failed try (save before error)
        H-->>O: "The Pickup PIN is incorrect."
    else PIN right
        H->>DB: request → Completed, Item → Given, receiver set
        H->>DB: +10 owner, +3 receiver, +round(5 × kg) owner if original Item
        H-->>O: notify both, "Handover completed."
    end
```

The PIN is stored encrypted (an `encrypted` cast), compared with `hash_equals`, and erased once used. Only a keyed fingerprint stays behind, so the same PIN is never issued twice for one Item.

### 3.5 Reuse: Remade Posts and Leftover Items

> **In plain English:** After you receive something, you can post photos of what you built with it, which earns 15 points. If you delete the post you lose those points. You can also list whatever you did not use as a new Item linked to the original; this is the "Reuse Chain".

**Remade Post.** `POST /projects` → [RemadePostController::store](../app/Http/Controllers/RemadePostController.php) validates a title, a caption of 10–1000 characters, 1–5 photos and at least one `item_ids` entry. [RemadePost::publish](../app/Models/RemadePost.php) then:
1. Locks the author's row.
2. Returns the existing post if this `submission_key` was already used, which protects against a double click.
3. Checks that every chosen Item was received by this author through a verified handover and is not hidden.
4. Saves the post, links the Items, saves the photos and adds a +15 point entry.

Deleting adds a −15 entry, removes the photos and soft-deletes the post ([ADR 0007](adr/0007-credit-remade-posts.md)).

**Leftover Item.** `GET /items/{source}/leftovers/create` is allowed only if `ItemPolicy::giveAwayLeftovers` passes: you are the verified receiver and the source Item is *Given* and not hidden. The form starts with the source's material and size, and the material cannot be changed. It is saved through the same `Item::publish` with `source_item_id` set. A leftover never earns the weight bonus, so material is counted once ([ADR 0006](adr/0006-preserve-reuse-history-independently-of-remade-posts.md)).

### 3.6 Points, dashboard and leaderboard

> **In plain English:** Points come from four things: giving (10), receiving (3), giving original material (5 per kg) and posting a project (15). The leaderboard adds these up per student and per faculty.

| Reason in `point_entries` | Points | Written by |
| --- | --- | --- |
| `verified_giveaway` | +10 to owner | `CompleteHandover` |
| `verified_receipt` | +3 to receiver | `CompleteHandover` |
| `original_weight_bonus` | +round(5 × estimated kg) to owner, original Items only | `CompleteHandover` |
| `remade_published` / `remade_deleted` | +15 / −15 | `RemadePost::publish` / `remove` |

[CommunityImpact](../app/Queries/CommunityImpact.php) builds the totals with SQL subqueries. **Materials saved** counts only *original* Items, not leftovers, that reached *Given* through a verified handover, using `estimated_weight`. [LeaderboardController](../app/Http/Controllers/LeaderboardController.php) sorts faculties and students by points, then kilograms, then name.

[DashboardController::index](../app/Http/Controllers/DashboardController.php) shows your Items grouped by material family (the course's Session 9 collection methods), incoming and outgoing requests with status filters, your point total, Items you received and your Remade Posts.

### 3.7 Moderation

> **In plain English:** Any signed-in student can report an Item. An admin then either marks the report as reviewed or hides the Item, which removes it from every public page and moves its photos to private storage. Admins can also block accounts and manage Categories.

```mermaid
flowchart LR
    A["Student: POST /items/{item}/reports<br/>reason + optional note"] --> B["ItemReport row<br/>item title copied"]
    B --> C{"Admin: PUT /admin/reports/{id}"}
    C -- "review" --> D["reviewed_at = now"]
    C -- "hide" --> E["photos → private hidden-items/<br/>item.hidden_at = now<br/>reviewed_at = now"]
    E --> F["Item returns 404 to everyone;<br/>open requests can still be resolved from the dashboard"]
```

- `/admin/*` routes need `auth` + `admin` ([CekAdmin](../app/Http/Middleware/CekAdmin.php)).
- [UserController::update](../app/Http/Controllers/Admin/UserController.php) only ever sets `is_blocked = true`, and an admin cannot block themselves.
- [Category::deleteIfUnused](../app/Models/Category.php) refuses to delete a Category that still has Materials.

---

## 4. Business rules and design decisions

The `docs/adr/` folder records why the main rules are the way they are. Each is enforced in code:

| ADR | Rule | Enforced in |
| --- | --- | --- |
| [0001](adr/0001-one-receiver-per-item.md) | One receiver takes the whole Item | `ItemRequestController::store` (`quantity` prohibited), `ItemRequest::accept` |
| [0002](adr/0002-use-one-usable-rectangle-per-item.md) | One usable rectangle (W × H cm, T mm) per Item | `items` columns, `Item::scopeFilter` |
| [0003](adr/0003-use-estimated-weight-for-impact-and-scoring.md) | Points and impact use the *estimated* weight | `CompleteHandover`, `CommunityImpact` |
| [0004](adr/0004-keep-item-details-fixed-during-requests.md) | No edits while requests are active | `ItemPolicy::update` |
| [0005](adr/0005-require-both-parties-to-confirm-handover.md) | Both people confirm the handover (PIN) | `CompleteHandover` |
| [0006](adr/0006-preserve-reuse-history-independently-of-remade-posts.md) | Reuse history stands on its own, apart from posts | `items.source_item_id`, `ItemPolicy::giveAwayLeftovers` |
| [0007](adr/0007-credit-remade-posts.md) | Remade Posts earn 15 points, reversed on delete | `RemadePost` |

Other rules worth knowing:
- **Race safety.** Every state change locks the Item row first and the request row second, always in that order (`ItemRequest::lockForChange`), and re-checks the policy on the locked data.
- **Contact stays private.** `email`, `whatsapp` and `github_id` are in `User::$hidden`. The pickup details panel is shown only to the accepted requester (`ItemRequestPolicy::viewPickup`).
- **WhatsApp lock.** You cannot clear your WhatsApp number while you have available or reserved Items, or active requests on your Items (`User::hasOutstandingItems`).

---

## 5. Known weak spots

Each item says how it was checked. **Verified** means the behaviour can be read directly in the cited code.

### Risky

| # | Issue | Evidence | Status |
| --- | --- | --- | --- |
| R1 | **Unsupported framework version.** The README says Laravel 11 security support ended on 12 March 2026 and `composer audit --locked` reports advisories. | [README.md](../README.md), [composer.json](../composer.json) | Verified (README); the advisory list itself was not re-run |
| R2 | **Public default demo password.** `demo_password` falls back to `OffcutDemo2026!`. If `OFFCUT_DEMO_DATA=true` is set on a public deploy without `OFFCUT_DEMO_PASSWORD`, the demo admin account has a password anyone can read in the repo. | [config/offcut.php](../config/offcut.php) | Verified |
| R3 | **GitHub login links accounts by email.** A GitHub profile whose email matches an existing account signs straight into that account. This is safe only if GitHub returns only verified emails. | [GitHubController::callback](../app/Http/Controllers/Auth/GitHubController.php) | Code verified; GitHub's email guarantee is **unverified** |
| R4 | **All proxies are trusted.** `trustProxies(at: '*')` is right behind Vercel's edge. On a host that is reached directly, such as alwaysdata, a client could fake `X-Forwarded-*` headers. | [bootstrap/app.php](../bootstrap/app.php) | Verified (config); real-world impact on alwaysdata **unverified** |

### Missing or broken features

| # | Issue | Evidence |
| --- | --- | --- |
| M1 | **No unblock.** Admins can block a user but there is no route or button to unblock one, so it must be done in the database. | [Admin/UserController](../app/Http/Controllers/Admin/UserController.php), [routes/web.php](../routes/web.php) |
| M2 | **No unhide.** A hidden Item stays hidden, and its photos stay in private storage, unless someone edits the database and moves the files by hand. | [ItemReport::markReviewed](../app/Models/ItemReport.php), [routes/web.php](../routes/web.php) |
| M3 | **No Material management.** Admins can manage Categories, but Materials and their densities come only from [CatalogSeeder](../database/seeders/CatalogSeeder.php). | [routes/web.php](../routes/web.php) |
| M4 | **Notifications are in-app only.** `ExchangeNotice::via()` returns `['database']`, so students only learn about a request or acceptance when they open the site. | [ExchangeNotice.php](../app/Notifications/ExchangeNotice.php) |

### Inconsistencies

| # | Issue | Evidence |
| --- | --- | --- |
| I1 | **Two different kilogram totals.** The dashboard's "My materials by family" uses `reported_weight ?? estimated_weight`; the leaderboard and impact totals always use `estimated_weight`. The same Items can show different kilograms in the two places. | [DashboardController](../app/Http/Controllers/DashboardController.php), [CommunityImpact](../app/Queries/CommunityImpact.php) |
| I2 | **Demo points are hard-coded.** `DemoSeeder` writes `'points' => 15` for Remade Posts instead of `RemadePost::PUBLISH_POINTS`, so changing the constant would leave demo data out of step. | [DemoSeeder.php](../database/seeders/DemoSeeder.php) |
| I3 | **Two hosting stories.** The README documents alwaysdata hosting, while the code ships a Vercel + Supabase setup. Which one is current is **unverified**. | [README.md](../README.md), [Dockerfile.vercel](../Dockerfile.vercel) |

### Code quality and dead code

| # | Issue | Evidence |
| --- | --- | --- |
| Q1 | **Database queries inside views.** `exchange/item` loads active requests and `exchange/notification-bell` counts unread notifications in `@php` blocks, instead of the controller passing the data in. It works, but is harder to test and can add queries on every page that shows the bell. | [exchange/item.blade.php](../resources/views/exchange/item.blade.php), [exchange/notification-bell.blade.php](../resources/views/exchange/notification-bell.blade.php) |
| Q2 | **Dashboard filters in PHP.** All of a user's requests are loaded, then filtered with collection methods. Fine at class-demo scale; slow for a user with many requests. | [DashboardController::index](../app/Http/Controllers/DashboardController.php) |
| Q3 | **Unused setting.** `RegisterController::$redirectTo` has no effect, because `registered()` returns its own redirect. | [RegisterController.php](../app/Http/Controllers/Auth/RegisterController.php) |
| Q4 | **Framework boilerplate.** The `inspire` console command is the Laravel default and unused. | [routes/console.php](../routes/console.php) |
| Q5 | **Middleware order matters.** `CekAdmin` calls `Auth::user()->cannot(...)` without a null check, so it must always run after `auth`. The only route group that uses it does so correctly. | [CekAdmin.php](../app/Http/Middleware/CekAdmin.php) |
| Q6 | **Feature tests only.** About 60 Pest feature tests cover the flows above, and there are no unit tests. The PIN generator's retry loop in `issuePin`, for example, is only tested indirectly. | `tests/Feature/` |

---

## 6. Running and testing

- **Run locally:** follow the XAMPP steps in [README.md](../README.md): `composer install`, `php artisan migrate --seed`, `php artisan storage:link`, `npm run build`, then `php artisan serve`. Seeding in `local` creates the demo accounts from `DemoSeeder` (for example `admin@offcut.example`), with the password from `OFFCUT_DEMO_PASSWORD` or its default.
- **Tests:** `php artisan test` runs Pest against SQLite in memory, as set in [phpunit.xml](../phpunit.xml). This needs the `pdo_sqlite` extension.

| Test file | Covers |
| --- | --- |
| `AccountsTest` | Register, profile, avatar, password reset, blocked accounts |
| `GitHubLoginTest` | GitHub sign-in, linking and finish-signup |
| `CatalogTest` | Publishing, editing, photos, expiry, Size Finder, filters |
| `ExchangeTest` | Requests, accept/reject, cancel, reminders, PIN and lockout, notifications |
| `ReuseTest` | Impact totals, Remade Posts, leftovers, gallery filters |
| `ModerationTest` | Reports, hiding, blocking, Category rules |
| `DashboardFamiliesTest`, `DashboardFilterTest` | Dashboard grouping and filters |
| `LayoutTest`, `PublicExperienceTest`, `DemoTest`, `TestAccountTest` | Layout, 404 page, home page, seeded demo data |

- **Knowledge graph:** `.ua/knowledge-graph.json` powers the Understand Anything dashboard (`/understand-dashboard`). Re-run `/understand` after big changes; it updates only changed files.

---

## 7. Glossary of technical terms

| Term | Plain English |
| --- | --- |
| **Laravel** | The PHP framework the whole app is built on. It supplies routing, database access, sign-in and more, so the team writes only Offcut's own rules. |
| **Route** | A line in `routes/web.php` saying "when someone visits this address with this method, run this controller function". |
| **Controller** | A class that handles one kind of page or action: it reads the request, asks the models to do the work, and picks a page to show. |
| **Model (Eloquent)** | A PHP class that stands for one database table, such as `Item` for `items`. Its methods hold the business rules. |
| **Migration** | A script that creates or changes a database table, so every copy of the app gets the same structure. |
| **Seeder / Factory** | Scripts that fill the database with starting data (categories, demo students) or with fake data for tests. |
| **Blade / view** | An HTML template with small `@if` / `{{ }}` tags that Laravel fills in before sending the page. |
| **Middleware** | A checkpoint every request passes through before reaching a controller, for example "must be signed in" or "must be an admin". |
| **Policy / Gate** | The rulebook for permissions: "may this user edit this Item?" Controllers ask with `Gate::authorize(...)`, which stops with a 403 error if the answer is no. |
| **Form Request / validation** | Rules that check form input (required, max length, image type) before any code runs, and send the user back with error messages if something is wrong. |
| **Enum** | A fixed list of allowed values, such as the four Item statuses, so a typo cannot create a fifth. |
| **Transaction** | A group of database changes that either all happen or none do. If the app crashes halfway, nothing is half-saved. |
| **Row lock (`lockForUpdate`)** | "Hold this row while I work on it." A second click at the same moment waits, then sees the new state, which stops two people accepting the same Item. |
| **Soft delete** | Marking a row as deleted (`deleted_at`) instead of erasing it, so history and point records still make sense. |
| **Session / flash message** | Short-term memory kept per browser between page loads. A flash message is shown once, such as "Request sent." |
| **CSRF token** | A hidden code in every form that proves the form came from Offcut, so another site cannot submit forms as you. Laravel adds it automatically. |
| **OAuth / Socialite** | The standard "Login with GitHub" handshake: GitHub confirms who you are without Offcut ever seeing your GitHub password. Socialite is the Laravel package that does it. |
| **Hash / `hash_equals`** | A one-way scramble of a secret. `hash_equals` compares two secrets in constant time so timing cannot leak the answer. |
| **Encrypted cast** | Laravel encrypts a column (the Pickup PIN) before saving and decrypts it when read, so the database alone does not reveal it. |
| **Disk / S3 / bucket** | A named place to store files. Locally it is a folder; on Vercel it is a Supabase Storage *bucket* reached through the S3 protocol. |
| **Vite** | The tool that bundles the CSS and JavaScript into the files the browser downloads. |
| **Docker / container** | A packaged, ready-to-run copy of the app and everything it needs. Vercel starts it on demand. |
| **FrankenPHP / Caddy** | The web server inside the container that runs PHP and serves the site. |
| **Advisory lock** | A Postgres "only one at a time" flag, used so two containers starting together do not both set up the database. |
| **Pest** | The testing tool. Each `it('…')` block in `tests/Feature` is one automatic check of a real user journey. |
| **Knowledge graph** | The `.ua/knowledge-graph.json` map of every file, class and function and how they connect, viewable in the Understand Anything dashboard. |
