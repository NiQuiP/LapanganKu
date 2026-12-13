# LapanganKu — Full-stack implementation issue

Status: MVP implemented and exercised against MySQL 8. Figma access remains blocked. Visual implementation uses the supplied PNG exports as authorized. See [design inventory](docs/design-inventory.md), [verification commands](README.md#verifikasi), and [decisions and limitations](docs/decisions.md). Unchecked items include work or verification still pending.

## 1. Mission and source of truth
Build an Indonesian sports-court rental website with working authentication, discovery, availability, bookings, payment simulation and role-based management. Do not deliver a static mockup.

Design reference: https://www.figma.com/design/K2C0YmK6w5PskjNKnZqmWB/LapanganKu-%E2%80%94-Final-High-Fidelity-Prototype---wireframePKM?node-id=10-121

The connected Figma account could not access the file. No visual details, screen names, colors or fonts have been verified. The roles, routes and business rules below are proposed defaults, not claims about the prototype. Before UI implementation, obtain access, inspect all relevant frames and prototype interactions, create a frame-to-route inventory, extract tokens and original assets, and reconcile this specification with the design. Preserve existing repository conventions if any. If access remains unavailable, document the blocker and label any temporary UI as provisional. Never claim pixel-perfect fidelity without comparing renders. Do not modify the original Figma file.

## 2. Proposed stack — Laravel (mandatory)
- Laravel 13 with PHP 8.3+ (use Laravel 12 if existing environment requires it); Composer 2. Verify compatibility before installing.
- Blade templates, Tailwind CSS, Alpine.js for interactive controls, Vite, Lucide icons. No Next.js, React SPA or separate Node backend.
- MySQL 8+ with InnoDB, Eloquent ORM, Laravel migrations, factories and seeders.
- Laravel session authentication (starter kit compatible with Blade or custom controllers using built-in Auth), Hash, Form Requests, middleware, Policies and Gates. CSRF protection on web routes.
- PHPUnit or Pest for unit/feature tests; Playwright or Laravel Dusk for browser tests. Run concurrency tests against actual MySQL, not SQLite.
- Mock payment by default; optional Midtrans Sandbox behind a service interface. No live charges.
- Laravel Scheduler and queued jobs (database queue for local MVP); local/public filesystem disk for authorized court images.
- Indonesian locale, IDR integer amounts, Asia/Jakarta display timezone; store timestamps in UTC. Deploy to PHP hosting/VPS with MySQL, HTTPS, scheduler and queue worker.
- Commit composer.lock and package lockfile. Document PHP extensions, database and exact versions.

## 3. Scope and permissions
| Actor | Actions |
|---|---|
| Guest | Browse, search, filter, detail, availability, register/login |
| Customer | Guest actions plus booking, checkout, payment, own tickets/history, favorites, reviews, profile |
| Owner | Manage own venues/courts/images, prices, schedule, reservations and revenue |
| Admin | Manage users, approve/suspend venues, monitor bookings/payments, audit actions |

Public registration creates CUSTOMER only. Owner elevation and admin provisioning require authorized admin action or explicit seed for development. Owner cannot access another owner's resources. Customer cannot access another customer's bookings. Enforce permissions in server and database queries, not just navigation.

MVP: authentication, discovery, schedule, atomic reservation, mock payment, ticket, history, owner inventory and admin moderation. Favorites, reviews, notification inbox and sandbox gateway are P1. Live payments, automated payouts, chat, maps integration, coupons and real refunds are out of MVP. Refund workflow is optional and must not claim money was returned without provider confirmation.

## 4. Route inventory (provisional)
| Route | Screen | Access |
|---|---|---|
| / | Home | Public |
| /lapangan | Search/filter list | Public |
| /lapangan/{id} | Detail and schedule | Public |
| /login, /register | Authentication | Public |
| /checkout/{booking} | Order summary/payment | Customer owner of booking |
| /booking/{id} | Status and ticket | Customer owner of booking |
| /booking | Booking history | Customer |
| /favorit, /profil | Saved courts/profile | Customer |
| /owner | Revenue/reservation overview | Owner |
| /owner/lapangan | Venue and court CRUD | Owner |
| /owner/jadwal | Slots and pricing | Owner |
| /owner/reservasi | Reservation list | Owner |
| /admin | Platform overview | Admin |
| /admin/users, /admin/mitra, /admin/transaksi | Moderation and transaction monitoring | Admin |

For each page implement loading, empty, error, success states; responsive desktop/tablet/mobile; accessible keyboard focus, labels, contrast and alt text. Reuse shared components: Navbar, Footer, CourtCard, SearchFilters, DatePicker, SlotPicker, BookingSummary, StatusBadge, DashboardLayout, Dialog, Toast, Skeleton. Use real DB queries for displayed data. No hardcoded business values in UI. Format prices with a shared Blade/PHP IDR formatter; use Alpine.js only for client interactions.

## 5. ERD
```mermaid
erDiagram
    USERS ||--o{ VENUES : owns
    USERS ||--o{ BOOKINGS : creates
    USERS ||--o{ FAVORITES : saves
    USERS ||--o{ NOTIFICATIONS : receives
    SPORT_TYPES ||--o{ COURTS : categorizes
    VENUES ||--o{ COURTS : contains
    COURTS ||--o{ COURT_IMAGES : has
    COURTS ||--o{ TIME_SLOTS : provides
    COURTS ||--o{ FAVORITES : receives
    BOOKINGS ||--|{ BOOKING_ITEMS : contains
    TIME_SLOTS ||--o{ BOOKING_ITEMS : reserved_in
    BOOKINGS ||--o{ PAYMENTS : paid_via
    BOOKINGS ||--o| REVIEWS : receives
```

### Data dictionary
All IDs UUID, all tables have created_at/updated_at where applicable. FKs indexed. Use restrictive deletion for transaction records; deactivate inventory instead of deleting history.

| Table | Fields and constraints |
|---|---|
| users | id PK, name, email normalized UNIQUE, password (nullable only for external auth), phone nullable, role CUSTOMER/OWNER/ADMIN, is_active |
| venues | id PK, owner_id FK users, name, address, description, status PENDING/APPROVED/SUSPENDED |
| sport_types | id PK, name UNIQUE |
| courts | id PK, venue_id FK, sport_type_id FK, name, description, price_per_hour integer >=0, is_active, facilities JSON array |
| court_images | id PK, court_id FK, image_url, sort_order |
| time_slots | id PK, court_id FK, start_at, end_at, price integer >=0, status AVAILABLE/HELD/BOOKED/BLOCKED, held_by_booking_id nullable FK bookings, hold_expires_at nullable; UNIQUE(court_id,start_at); end_at > start_at |
| bookings | id PK, user_id FK, booking_code UNIQUE, status PENDING/CONFIRMED/COMPLETED/EXPIRED/CANCELLED (optional REFUND_PENDING/REFUNDED), total_price integer >=0, expires_at, idempotency_key, UNIQUE(user_id,idempotency_key) |
| booking_items | id PK, booking_id FK, slot_id FK, price snapshot integer >=0, UNIQUE(booking_id,slot_id) |
| payments | id PK, booking_id FK, amount, method, provider, reference UNIQUE, status PENDING/PAID/FAILED/EXPIRED (optional REFUNDED), paid_at nullable |
| reviews | id PK, booking_id FK UNIQUE, rating 1..5, comment |
| favorites | id PK, user_id FK, court_id FK, UNIQUE(user_id,court_id) |
| notifications | id PK, user_id FK, message, read_at nullable |

Use one-hour fixed slots aligned to local hour boundaries for MVP, with a booking containing contiguous slots of one court. This prevents overlapping slot definitions when paired with uniqueness and server validation. Add database CHECK constraints via SQL migration where ORM cannot express them. `held_by_booking_id` points to the current booking for HELD or BOOKED slots and is cleared on release; historical booking_items remain. MySQL does not support partial unique indexes: use a nullable generated column `paid_booking_id` (CASE WHEN status = 'PAID' THEN booking_id ELSE NULL END) with a UNIQUE index to prevent two successful payment rows per booking; duplicate external charges still need reconciliation. Add provider event deduplication persistence if integrating real sandbox webhooks. Review only completed bookings.

## 6. Use case model
```mermaid
flowchart LR
 G[Guest] --> A([Browse and search])
 G --> B([Register and login])
 C[Customer] --> A
 C --> D([Select court and slot])
 C --> E([Create booking])
 E -.->|include| F([Validate and lock slot])
 C --> H([Pay and receive ticket])
 C --> I([View own history])
 C --> J([Review and favorite])
 O[Owner] --> K([Manage own courts and slots])
 O --> L([Manage own reservations and revenue])
 M[Admin] --> N([Moderate venues and users])
 M --> P([Monitor transactions])
```

### UC-01 Create booking
Preconditions: authenticated active customer, approved active court, future slots. Main flow: select contiguous slots, request booking with idempotency key, server locks rows and recalculates total, creates PENDING booking, sets HELD and expiration, returns checkout. Alternate flow: unavailable slot -> 409 and refresh; invalid input -> 422; retry with same key -> same booking (reject changed payload). Postcondition: all requested slots held or none.

### UC-02 Pay booking
Preconditions: valid unexpired pending booking owned by customer. Create payment attempt, simulate payment (development only) or obtain sandbox checkout, verify server-side payment result, transition atomically to CONFIRMED/BOOKED, show ticket. Failure leaves pending until retry or expiry. Duplicate webhook no duplicate side effects. Late payment or amount mismatch goes to reconciliation, never steals a slot from another user.

### UC-03 Manage inventory
Owner creates venue, admin approves, owner adds courts and valid slots. Owner may block available future slots; cannot edit occupied slots or historical price snapshots. Suspension blocks new bookings while preserving existing reservations for resolution.

## 7. Activity diagram
```mermaid
flowchart TD
 A([Start]) --> B[Browse and select court]
 B --> C[Choose date and slots]
 C --> D{Authenticated?}
 D -->|No| E[Login]
 E --> F[Create booking and lock slots]
 D -->|Yes| F
 F --> G{Available?}
 G -->|No| C
 G -->|Yes| H[Pending checkout]
 H --> I{Verified payment before expiry?}
 I -->|Yes| J[Confirm booking and ticket]
 I -->|No, expired| K[Expire and release slots]
 I -->|Retry allowed| H
 J --> L[Complete after rental]
 L --> M[Optional review]
 M --> N([Finish])
 K --> N
```

## 8. Sequence diagram
```mermaid
sequenceDiagram
 actor C as Customer
 participant W as Web UI
 participant A as API
 participant D as MySQL
 participant P as Payment adapter
 C->>W: Select slots
 W->>A: POST bookings
 A->>D: Begin transaction, lock rows, validate
 alt available
 D-->>A: Pending booking committed
 A-->>W: Booking ID and expiry
 W->>A: Create payment
 A->>P: Create checkout
 P-->>W: Payment UI (via API response)
 C->>P: Pay
 P->>A: Verified callback or dev simulation
 A->>D: Atomic payment and booking confirmation
 W->>A: Fetch booking status
 A-->>W: Confirmed ticket
 else unavailable
 A-->>W: 409 Conflict
 end
```

## 9. State diagram
```mermaid
stateDiagram-v2
 [*] --> Pending
 Pending --> Confirmed: Verified payment
 Pending --> Expired: Hold expired
 Pending --> Cancelled: Customer cancellation before payment
 Confirmed --> Completed: Rental finished
 Completed --> [*]
 Expired --> [*]
 Cancelled --> [*]
```
Slot states: AVAILABLE -> HELD -> BOOKED; HELD -> AVAILABLE on cancellation/expiry; AVAILABLE <-> BLOCKED by owner. BOOKED slots remain historical and never become available for past times. Optional approved refund state machine must be implemented separately before enabling confirmed cancellations.

## 10. Architecture
```mermaid
flowchart TD
 B[Customer / Owner / Admin browser] --> UI[Blade views and components]
 UI --> API[Laravel routes and controllers]
 API --> AUTH[Laravel Auth, Policies and middleware]
 API --> S[Domain services]
 S --> ORM[Eloquent]
 ORM --> DB[(MySQL)]
 S --> P[Payment adapter]
 S --> I[Image storage]
```

## 11. Business rules and concurrency
- Default hold duration 15 minutes, configurable. Use database time and server timestamps, not browser countdown for authority.
- POST booking receives only slot IDs and idempotency key; never trust customer price or user ID. Require a single court, contiguous future slots, allowed duration and approved venue.
- In one DB transaction, lock slot rows in deterministic ID order using SELECT FOR UPDATE or equivalent guarded update; validate all, create booking/items, set hold owner and expiry. Roll back on any conflict. Return 409. Use bounded retry for serialization/deadlock errors.
- Expire pending bookings via Laravel Scheduler (`bookings:expire` every minute, withoutOverlapping) plus opportunistic cleanup. Lock booking and its slots consistently with payment and cancellation paths; handle deadlock with bounded retry. Release only slots currently owned by that booking. Do not free confirmed slots. Avoid external API calls inside DB transactions.
- Payment confirmation locks booking and relevant slots, verifies amount/currency/provider reference and active hold, updates payment and booking exactly once. Late or mismatched payment is recorded for reconciliation and must not confirm expired booking. Never trust redirect URL or client 'success' event.
- Mock payment uses authenticated dev-only endpoint, disabled in production unless explicitly configured as isolated demo with clear simulation banner. No real card data collected.
- Revenue totals use verified paid amounts and clearly defined refund handling, grouped by local dates. Owner sees only own venue data.
- Reviews only by booking customer after COMPLETED; one review per booking. Favorite toggle idempotent. No payment secrets or hashes in response.

## 12. API contract
All JSON errors use `{error:{code,message,details?}}`; standard 401/403/404/409/422/429/500. Paginate list endpoints. Validate all inputs; enforce authorization and resource ownership.

| Method and route | Purpose |
|---|---|
| POST /register | Create customer |
| POST /login, POST /logout | Laravel session authentication |
| GET /api/courts | Search by query, sport, price, pagination |
| GET /api/courts/{id} | Approved active court details |
| GET /api/courts/{id}/slots?date=YYYY-MM-DD | Availability in Jakarta time |
| POST /api/bookings | Atomic reservation, body slotIds + idempotencyKey |
| GET /api/bookings | Own history |
| GET /api/bookings/{id} | Own booking status/ticket |
| POST /api/bookings/{id}/cancel | Cancel pending booking |
| POST /api/bookings/{id}/payments | Create/reuse payment attempt |
| POST /api/payments/webhook | Verify provider callback, idempotent |
| POST /api/dev/payments/{id}/simulate | Dev-only success/failure simulation |
| GET/PUT/DELETE /api/favorites | List/add/remove own favorites (courtId input for mutations) |
| POST /api/bookings/{id}/review | Review completed booking |
| GET/PATCH /api/me | Profile |
| GET /api/notifications | Own inbox |
| PATCH /api/notifications/{id} | Mark own notification read |
| GET/POST /api/owner/venues | Own venue list/create |
| PATCH /api/owner/venues/{id} | Update own venue |
| GET/POST /api/owner/courts | List/create own courts |
| PATCH /api/owner/courts/{id} | Update/deactivate own court |
| GET/POST /api/owner/slots | Own schedule list/create |
| PATCH /api/owner/slots/{id} | Update available future slot |
| GET /api/owner/bookings | Own reservations |
| GET /api/owner/revenue | Own revenue summary |
| GET /api/admin/users | User list |
| PATCH /api/admin/users/{id} | Authorized role/status update |
| GET /api/admin/venues | Moderation queue |
| PATCH /api/admin/venues/{id} | Approve/suspend |
| GET /api/admin/transactions | Transaction monitoring |
| Artisan bookings:expire (scheduled, not HTTP) | Expire pending bookings and release holds |

## 13. Laravel repository structure
```text
lapanganku/
  app/
    Models/
    Enums/
    Http/Controllers/{Auth,Customer,Owner,Admin}/
    Http/Requests/
    Http/Middleware/
    Policies/
    Services/{Booking,Payment,Court,Notification}/
    Jobs/
    Console/Commands/
  database/{migrations,factories,seeders}/
  resources/views/{layouts,components,public,auth,customer,owner,admin}/
  resources/{css,js}/
  routes/{web.php,console.php}
  public/
  storage/app/public/
  tests/{Unit,Feature}/
  docs/{design-inventory.md,architecture.md,decisions.md}
  .env.example
  README.md
  issue.md
```
Use named routes, implicit model binding with ownership policies, Blade layouts and components, Form Requests and thin controllers. Put booking and payment transaction logic in services using DB::transaction and lockForUpdate. For same-origin Blade AJAX endpoints use the web middleware group and session auth, including CSRF; `/api/` URL prefixes do not require stateless API middleware. Exempt only the verified provider webhook from CSRF, never ordinary customer mutations. Use web redirects and validation messages for HTML forms; JSON endpoints retain the error contract.

### Local setup (Windows / Laragon or equivalent)
```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```
On Windows PowerShell use `Copy-Item .env.example .env` instead of `cp` if needed. Configure MySQL credentials and create the database before migrating. In separate terminals run `npm run dev` for frontend development, `php artisan schedule:work` for expiry and `php artisan queue:work` for queued tasks. Run `php artisan test` and browser tests before release. Never run destructive migration reset against production.

## 14. Implementation backlog (ordered)
### Phase 0 — Design audit and bootstrap
- [ ] Inspect repository, Figma frames, interactions, typography/colors/spacing, assets and component mappings. Record inaccessible or ambiguous frames.
- [ ] Create design-inventory.md linking each route to actual frame IDs; document discrepancies and prioritize design fidelity for verified screens.
- [ ] Bootstrap Laravel, Pint, Vite, environment validation, MySQL and README.

### Phase 1 — Database and auth
- [x] Implement Eloquent models and relationships, Laravel migrations, MySQL constraints and repeatable seeders.
- [x] Seed sports categories, approved/pending venues, courts, future slots and development-only customer/owner/admin accounts; no real personal data.
- [x] Implement login/register/logout, password hashing, server authorization, protected routes and resource ownership.

### Phase 2 — Discovery
- [ ] Implement home, court list, search/filter and detail pages from verified Figma frames.
- [x] Implement real availability query, date picker and multi-slot selection.
- [ ] Implement responsive states, keyboard interactions and asset reuse.

### Phase 3 — Booking and payment (critical path)
- [x] Implement atomic hold creation and idempotency with integration tests against MySQL.
- [x] Implement checkout, price snapshots, timer, expiry cleanup and pending cancellation.
- [ ] Implement mock payment adapter, development simulator, status polling, confirmed ticket and history.
- [ ] Add optional sandbox adapter with signed webhooks, retry/reconciliation and event deduplication.

### Phase 4 — Owner and admin
- [ ] Owner venue/court CRUD, images, slot generation/blocking, reservation list and revenue.
- [x] Admin user/venue moderation and transaction list; log sensitive administrative changes without secrets.
- [ ] Ensure no cross-tenant data leak.

### Phase 5 — Polish and P1 features
- [x] Favorites, verified reviews, notification inbox and profile editing.
- [ ] Compare screenshots with actual Figma at matching viewport sizes; fix in-scope visual differences.
- [x] Run unit/integration/E2E tests, Laravel Pint, PHP tests and Vite production build.
- [x] Document setup, demo credentials, limitations and deployment.

## 15. Acceptance tests / definition of done
| Test | Expected result |
|---|---|
| Two customers request same slot concurrently | Exactly one booking succeeds, other 409 |
| Multi-slot request includes unavailable slot | No partial hold |
| User changes submitted amount | Server computes correct price |
| Repeated booking request with same key | No duplicate booking |
| Hold expires | Booking EXPIRED, only its own held slots released |
| Payment races with expiry | Consistent terminal outcome, late payment flagged |
| Duplicate payment callback | One successful transition, no duplicate notification |
| Wrong amount/reference or forged webhook | No confirmation |
| Customer requests another customer's ticket | Denied |
| Owner changes another owner's court | Denied |
| Owner blocks held/booked slot | Rejected |
| Guest tries checkout | Auth required; return to selection after login |
| Suspended venue | No new bookings |
| Review before completed booking | Rejected |
| Mobile 360px and desktop 1440px | No unintended overflow, usable navigation |
| Fresh database setup | Migrate/seed successfully using documented commands |

Additional security: CSRF protection for cookie-auth mutations, rate limits on login and booking, secure cookies, validation of uploads (type/size; private credentials never exposed), parameterized queries, safe error messages, secrets in environment only. Do not log payment payload secrets or password hashes. Use `.env.example` with placeholders for APP_KEY, APP_URL, DB_CONNECTION=mysql, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD, PAYMENT_MODE, optional MIDTRANS_SERVER_KEY and MIDTRANS_CLIENT_KEY.

## 16. Instructions for coding agent
Read this entire issue before editing. Work phase by phase, inspect existing code first, report assumptions and blockers, and update checkboxes only after implementation and verification. Do not invent Figma colors or screen contents. Use original Figma assets locally where authorized; never use screenshot as website background. Prioritize working database-backed flows and transactional correctness. No placeholder handlers or fake success in production. Provide readable source, migration files, seed, tests, README, environment sample and reproducible run commands. Do not claim tests passed unless actually executed. If credentials/access are missing, use isolated development mocks and document them. Finish with implemented features, changed files, test results and unresolved issues.
