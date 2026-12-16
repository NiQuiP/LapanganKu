# Graph Report - lapanganku-midtrans-pr-20261216  (2026-12-16)

## Corpus Check
- 130 files · ~29,100 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 21 file(s) not represented in the graph (top: (none) 18, .example 1, .xml 1)

## Summary
- 609 nodes · 1085 edges · 77 communities (14 shown, 63 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 46 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `4bca770f`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Graph-First Codebase Lookup
- Illuminate\Database\Eloquent\Concerns\HasUuids
- Booking
- composer.json
- Illuminate\Http\Request
- Illuminate\Database\Schema\Blueprint
- package.json
- Payment
- LapanganKu
- MidtransPaymentTest
- settings-help.blade.php
- AppServiceProvider.php
- Laravel Application
- ExampleTest
- help.blade.php
- web.php
- bootstrap/app.php
- User
- PasswordResetController.php
- UserFactory.php
- NotifyBookingConfirmed

## God Nodes (most connected - your core abstractions)
1. `Booking` - 43 edges
2. `BookingService` - 36 edges
3. `Payment` - 34 edges
4. `User` - 20 edges
5. `Court` - 19 edges
6. `OwnerController` - 17 edges
7. `Venue` - 15 edges
8. `MidtransPaymentTest` - 15 edges
9. `BookingController` - 13 edges
10. `BookingFlowTest` - 12 edges

## Surprising Connections (you probably didn't know these)
- `Akun demo` --references--> `DatabaseSeeder`  [INFERRED]
  README.md → database/seeders/DatabaseSeeder.php
- `{closure#2}()` --references--> `Payment`  [EXTRACTED]
  tests/Feature/MidtransPaymentTest.php → app/Models/Payment.php
- `{closure#1}()` --references--> `BookingService`  [EXTRACTED]
  routes/console.php → app/Services/BookingService.php
- `{closure#7}()` --references--> `TimeSlot`  [EXTRACTED]
  app/Services/BookingService.php → app/Models/TimeSlot.php
- `BookingController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/BookingController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (77 total, 63 thin omitted)

### Community 0 - "Graph-First Codebase Lookup"
Cohesion: 0.21
Nodes (12): Concept Explanation, Graphify Hooks, Project Knowledge Graph, Graph Path Lookup, Project Graphify Workflow, Broad Graph Queries, Full Graph JSON Rewrite, Graphify Architecture Report (+4 more)

### Community 1 - "Illuminate\Database\Eloquent\Concerns\HasUuids"
Cohesion: 0.07
Nodes (14): {closure#2}(), {closure#3}(), AuditLog, BookingItem, BookingNotification, Court, CourtImage, Favorite (+6 more)

### Community 2 - "Booking"
Cohesion: 0.08
Nodes (14): BookingController, {closure#1}(), ReserveSlots, Booking, BookingService, {closure#1}(), {closure#2}(), {closure#3}() (+6 more)

### Community 3 - "composer.json"
Cohesion: 0.04
Nodes (48): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+40 more)

### Community 4 - "Illuminate\Http\Request"
Cohesion: 0.08
Nodes (8): AccountController, AdminController, AuthController, Controller, CourtController, MidtransWebhookController, OwnerController, PasswordResetController

### Community 5 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.06
Nodes (32): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}() (+24 more)

### Community 6 - "package.json"
Cohesion: 0.06
Nodes (38): dependencies, alpinejs@^3.17.6, lucide@^1.91.0, qrcode@^1.5.4, devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, @playwright/test@^1.66.0 (+30 more)

### Community 7 - "Payment"
Cohesion: 0.09
Nodes (6): {closure#1}(), {closure#2}(), ManualPaymentController, Payment, MidtransGateway, {closure#2}()

### Community 9 - "LapanganKu"
Cohesion: 0.13
Nodes (11): Arsitektur, Keputusan dan batasan, Acuan mobile, Inventaris desain, Akun demo, Deployment, LapanganKu, Lupa password (+3 more)

### Community 11 - "MidtransPaymentTest"
Cohesion: 0.09
Nodes (6): BookingFlowTest, ExampleTest, LoginThrottleTest, MidtransPaymentTest, PasswordResetTest, TestCase

### Community 13 - "AppServiceProvider.php"
Cohesion: 0.18
Nodes (5): AppServiceProvider, {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 15 - "Laravel Application"
Cohesion: 0.50
Nodes (3): Agent Setup, Laravel Application, Prerequisites

### Community 63 - "bootstrap/app.php"
Cohesion: 0.13
Nodes (6): RequireRole, DynamicQris, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 67 - "User"
Cohesion: 0.24
Nodes (3): User, BookingPolicy, {closure#1}()

## Knowledge Gaps
- **5 isolated node(s):** `account.help-content`, `account.help-content`, `Graphify Hooks`, `Markdown Section Lookup`, `Graphify Wiki Index`
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 237 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **63 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Booking` connect `Booking` to `Illuminate\Database\Eloquent\Concerns\HasUuids`, `User`, `Illuminate\Http\Request`, `Payment`, `NotifyBookingConfirmed`, `MidtransPaymentTest`?**
  _High betweenness centrality (0.058) - this node is a cross-community bridge._
- **What connects `account.help-content`, `account.help-content`, `Graphify Hooks` to the rest of the system?**
  _5 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Illuminate\Database\Eloquent\Concerns\HasUuids` be split into smaller, more focused modules?**
  _Cohesion score 0.06688311688311688 - nodes in this community are weakly interconnected._
- **Why does `Payment` connect `Payment` to `Illuminate\Database\Eloquent\Concerns\HasUuids`, `Booking`, `Illuminate\Http\Request`, `MidtransPaymentTest`, `web.php`?**
  _High betweenness centrality (0.057) - this node is a cross-community bridge._
- **Should `Booking` be split into smaller, more focused modules?**
  _Cohesion score 0.08357685563997662 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Illuminate\Database\Eloquent\Concerns\HasUuids`, `Booking`, `Illuminate\Http\Request`, `UserFactory.php`, `AuthController.php`, `Payment`, `MidtransPaymentTest`, `web.php`?**
  _High betweenness centrality (0.048) - this node is a cross-community bridge._
- **Should `composer.json` be split into smaller, more focused modules?**
  _Cohesion score 0.04081632653061224 - nodes in this community are weakly interconnected._