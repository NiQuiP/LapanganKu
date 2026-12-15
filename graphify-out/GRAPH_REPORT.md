# Graph Report - manual-payment-pr  (2026-12-16)

## Corpus Check
- 116 files · ~25,547 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 21 file(s) not represented in the graph (top: (none) 18, .example 1, .xml 1)

## Summary
- 508 nodes · 861 edges · 67 communities (14 shown, 53 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 36 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `dfd02ed2`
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
- User
- Court
- BookingFlowTest
- settings-help.blade.php
- AppServiceProvider
- Laravel Application
- ExampleTest
- help.blade.php
- LapanganKu
- web.php

## God Nodes (most connected - your core abstractions)
1. `Booking` - 33 edges
2. `BookingService` - 24 edges
3. `Payment` - 21 edges
4. `User` - 19 edges
5. `OwnerController` - 18 edges
6. `Court` - 18 edges
7. `Venue` - 14 edges
8. `AccountController` - 13 edges
9. `BookingController` - 13 edges
10. `BookingFlowTest` - 12 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `BookingService`  [EXTRACTED]
  routes/console.php → app/Services/BookingService.php
- `BookingController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/BookingController.php → app/Http/Controllers/Controller.php
- `CourtController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/CourtController.php → app/Http/Controllers/Controller.php
- `ManualPaymentController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/ManualPaymentController.php → app/Http/Controllers/Controller.php
- `CourtController` --references--> `BookingService`  [EXTRACTED]
  app/Http/Controllers/CourtController.php → app/Services/BookingService.php

## Import Cycles
- None detected.

## Communities (67 total, 53 thin omitted)

### Community 0 - "Graph-First Codebase Lookup"
Cohesion: 0.21
Nodes (12): Concept Explanation, Graphify Hooks, Project Knowledge Graph, Graph Path Lookup, Project Graphify Workflow, Broad Graph Queries, Full Graph JSON Rewrite, Graphify Architecture Report (+4 more)

### Community 1 - "Illuminate\Database\Eloquent\Concerns\HasUuids"
Cohesion: 0.12
Nodes (8): AuditLog, BookingItem, BookingNotification, CourtImage, Favorite, Review, SportType, Venue

### Community 2 - "Booking"
Cohesion: 0.07
Nodes (15): BookingController, {closure#1}(), ReserveSlots, NotifyBookingConfirmed, Booking, TimeSlot, BookingService, {closure#1}() (+7 more)

### Community 3 - "composer.json"
Cohesion: 0.04
Nodes (47): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+39 more)

### Community 4 - "Illuminate\Http\Request"
Cohesion: 0.10
Nodes (7): AccountController, AdminController, {closure#2}(), {closure#4}(), AuthController, Controller, OwnerController

### Community 5 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.07
Nodes (28): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}() (+20 more)

### Community 6 - "package.json"
Cohesion: 0.06
Nodes (37): dependencies, alpinejs@^3.17.6, lucide@^1.91.0, qrcode@^1.5.4, devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, @playwright/test@^1.66.0 (+29 more)

### Community 7 - "Payment"
Cohesion: 0.17
Nodes (5): {closure#1}(), {closure#2}(), ManualPaymentController, Payment, DynamicQris

### Community 9 - "User"
Cohesion: 0.11
Nodes (4): User, BookingPolicy, UserFactory, DatabaseSeeder

### Community 10 - "Court"
Cohesion: 0.08
Nodes (4): CourtController, {closure#2}(), {closure#3}(), Court

### Community 11 - "BookingFlowTest"
Cohesion: 0.18
Nodes (3): BookingFlowTest, ExampleTest, TestCase

### Community 15 - "Laravel Application"
Cohesion: 0.50
Nodes (3): Agent Setup, Laravel Application, Prerequisites

### Community 62 - "LapanganKu"
Cohesion: 0.15
Nodes (9): Arsitektur, Keputusan dan batasan, Acuan mobile, Inventaris desain, Akun demo, Deployment, LapanganKu, Menjalankan secara lokal (+1 more)

### Community 63 - "web.php"
Cohesion: 0.07
Nodes (5): RequireRole, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

## Knowledge Gaps
- **5 isolated node(s):** `account.help-content`, `account.help-content`, `Graphify Hooks`, `Markdown Section Lookup`, `Graphify Wiki Index`
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 199 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **53 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Booking` connect `Booking` to `Illuminate\Database\Eloquent\Concerns\HasUuids`, `Illuminate\Http\Request`, `Payment`, `User`, `Court`?**
  _High betweenness centrality (0.052) - this node is a cross-community bridge._
- **What connects `account.help-content`, `account.help-content`, `Graphify Hooks` to the rest of the system?**
  _5 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Illuminate\Database\Eloquent\Concerns\HasUuids` be split into smaller, more focused modules?**
  _Cohesion score 0.125 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Illuminate\Database\Eloquent\Concerns\HasUuids`, `Booking`, `Illuminate\Http\Request`, `Payment`, `Court`, `web.php`?**
  _High betweenness centrality (0.038) - this node is a cross-community bridge._
- **Should `Booking` be split into smaller, more focused modules?**
  _Cohesion score 0.07467532467532467 - nodes in this community are weakly interconnected._
- **Why does `BookingService` connect `Booking` to `Illuminate\Database\Eloquent\Concerns\HasUuids`, `Court`, `Payment`?**
  _High betweenness centrality (0.037) - this node is a cross-community bridge._
- **Should `composer.json` be split into smaller, more focused modules?**
  _Cohesion score 0.041666666666666664 - nodes in this community are weakly interconnected._