# Graph Report - LapanganKu  (2026-12-13)

## Corpus Check
- 108 files · ~24,770 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 20 file(s) not represented in the graph (top: (none) 17, .example 1, .xml 1)

## Summary
- 496 nodes · 808 edges · 64 communities (14 shown, 50 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 35 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Graph-First Codebase Lookup
- Illuminate\Database\Eloquent\Concerns\HasUuids
- Booking
- composer.json
- Illuminate\Http\Request
- Illuminate\Database\Schema\Blueprint
- package.json
- web.php
- LapanganKu — Full-stack implementation issue
- User
- Court
- BookingFlowTest
- settings-help.blade.php
- AppServiceProvider
- Laravel Application
- ExampleTest
- help.blade.php
- NotifyBookingConfirmed
- README.md
- UserFactory.php

## God Nodes (most connected - your core abstractions)
1. `Booking` - 28 edges
2. `BookingService` - 19 edges
3. `OwnerController` - 17 edges
4. `User` - 17 edges
5. `LapanganKu — Full-stack implementation issue` - 17 edges
6. `Court` - 16 edges
7. `AccountController` - 13 edges
8. `Venue` - 13 edges
9. `BookingController` - 12 edges
10. `BookingFlowTest` - 11 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `BookingService`  [EXTRACTED]
  routes/console.php → app/Services/BookingService.php
- `{closure#4}()` --references--> `TimeSlot`  [EXTRACTED]
  app/Services/BookingService.php → app/Models/TimeSlot.php
- `CourtController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/CourtController.php → app/Http/Controllers/Controller.php
- `CourtController` --references--> `BookingService`  [EXTRACTED]
  app/Http/Controllers/CourtController.php → app/Services/BookingService.php
- `BookingController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/BookingController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (64 total, 50 thin omitted)

### Community 0 - "Graph-First Codebase Lookup"
Cohesion: 0.21
Nodes (12): Concept Explanation, Graphify Hooks, Project Knowledge Graph, Graph Path Lookup, Project Graphify Workflow, Broad Graph Queries, Full Graph JSON Rewrite, Graphify Architecture Report (+4 more)

### Community 1 - "Illuminate\Database\Eloquent\Concerns\HasUuids"
Cohesion: 0.11
Nodes (10): AuditLog, BookingItem, BookingNotification, CourtImage, Favorite, Review, SportType, TimeSlot (+2 more)

### Community 2 - "Booking"
Cohesion: 0.10
Nodes (12): BookingController, {closure#1}(), ReserveSlots, Booking, Payment, BookingService, {closure#1}(), {closure#2}() (+4 more)

### Community 3 - "composer.json"
Cohesion: 0.04
Nodes (47): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+39 more)

### Community 4 - "Illuminate\Http\Request"
Cohesion: 0.12
Nodes (5): AccountController, AdminController, AuthController, Controller, OwnerController

### Community 5 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.08
Nodes (26): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}() (+18 more)

### Community 6 - "package.json"
Cohesion: 0.08
Nodes (29): dependencies, alpinejs@^3.17.6, lucide@^1.91.0, devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, @playwright/test@^1.66.0, tailwindcss@^4.0.0 (+21 more)

### Community 7 - "web.php"
Cohesion: 0.06
Nodes (5): RequireRole, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 8 - "LapanganKu — Full-stack implementation issue"
Cohesion: 0.07
Nodes (28): 10. Architecture, 11. Business rules and concurrency, 12. API contract, 13. Laravel repository structure, 14. Implementation backlog (ordered), 15. Acceptance tests / definition of done, 16. Instructions for coding agent, 1. Mission and source of truth (+20 more)

### Community 9 - "User"
Cohesion: 0.13
Nodes (4): {closure#2}(), {closure#4}(), User, BookingPolicy

### Community 10 - "Court"
Cohesion: 0.09
Nodes (5): CourtController, {closure#2}(), {closure#3}(), Court, DatabaseSeeder

### Community 11 - "BookingFlowTest"
Cohesion: 0.19
Nodes (3): BookingFlowTest, ExampleTest, TestCase

### Community 15 - "Laravel Application"
Cohesion: 0.50
Nodes (3): Agent Setup, Laravel Application, Prerequisites

### Community 62 - "README.md"
Cohesion: 0.16
Nodes (9): Arsitektur, Keputusan dan batasan, Adaptasi mobile, Inventaris desain, Akun demo, Deployment, LapanganKu, Menjalankan secara lokal (+1 more)

## Knowledge Gaps
- **5 isolated node(s):** `account.help-content`, `account.help-content`, `Graphify Hooks`, `Markdown Section Lookup`, `Graphify Wiki Index`
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 208 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **50 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Booking` connect `Booking` to `Illuminate\Database\Eloquent\Concerns\HasUuids`, `Illuminate\Http\Request`, `User`, `Court`, `NotifyBookingConfirmed`?**
  _High betweenness centrality (0.039) - this node is a cross-community bridge._
- **What connects `account.help-content`, `account.help-content`, `Graphify Hooks` to the rest of the system?**
  _5 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Illuminate\Database\Eloquent\Concerns\HasUuids` be split into smaller, more focused modules?**
  _Cohesion score 0.1111111111111111 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Illuminate\Database\Eloquent\Concerns\HasUuids`, `Booking`, `Illuminate\Http\Request`, `web.php`, `Court`, `UserFactory.php`?**
  _High betweenness centrality (0.034) - this node is a cross-community bridge._
- **Should `Booking` be split into smaller, more focused modules?**
  _Cohesion score 0.09565217391304348 - nodes in this community are weakly interconnected._
- **Why does `BookingService` connect `Booking` to `User`, `Court`?**
  _High betweenness centrality (0.024) - this node is a cross-community bridge._
- **Should `composer.json` be split into smaller, more focused modules?**
  _Cohesion score 0.041666666666666664 - nodes in this community are weakly interconnected._