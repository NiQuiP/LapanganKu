# Graph Report - lapanganku-review-20261216  (2026-12-16)

## Corpus Check
- 136 files · ~32,857 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 21 file(s) not represented in the graph (top: (none) 18, .example 1, .xml 1)

## Summary
- 687 nodes · 1240 edges · 81 communities (15 shown, 66 thin omitted)
- Extraction: 94% EXTRACTED · 6% INFERRED · 0% AMBIGUOUS · INFERRED: 73 edges (avg confidence: 0.88)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `2d3e7a61`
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
- bootstrap/app.php
- DatabaseSeeder.php
- AppServiceProvider.php
- settings-help.blade.php
- Prioritas Rendah (Low)
- Laravel Application
- ExampleTest
- help.blade.php
- PasswordResetController.php
- ProvisionDemoAccounts.php
- MidtransPaymentTest
- BookingFlowTest
- UserFactory.php
- User
- Payment
- OwnerController.php

## God Nodes (most connected - your core abstractions)
1. `Booking` - 48 edges
2. `BookingService` - 40 edges
3. `Payment` - 36 edges
4. `User` - 28 edges
5. `BookingFlowTest` - 23 edges
6. `OwnerController` - 19 edges
7. `Court` - 19 edges
8. `Venue` - 15 edges
9. `MidtransPaymentTest` - 15 edges
10. `BookingController` - 14 edges

## Surprising Connections (you probably didn't know these)
- `Persiapan Sebelum Mulai` --references--> `RequireRole`  [INFERRED]
  bug.md → app/Http/Middleware/RequireRole.php
- `[BUG-04] Tidak Ada Audit Log Saat Admin Mengirim Instruksi Pembayaran Manual` --references--> `AuditLog`  [INFERRED]
  bug.md → app/Models/AuditLog.php
- `[BUG-03] Pembayaran Manual Kedaluwarsa yang Masih `PENDING` Menyembunyikan Peringatan di UI Admin` --references--> `BookingService`  [INFERRED]
  bug.md → app/Services/BookingService.php
- `Persiapan Sebelum Mulai` --references--> `BookingService`  [INFERRED]
  bug.md → app/Services/BookingService.php
- `[BUG-08] Endpoint API Admin Belum Lengkap & Data Penting Tersembunyi di `Payment`` --references--> `Payment`  [INFERRED]
  bug.md → app/Models/Payment.php

## Import Cycles
- None detected.

## Communities (81 total, 66 thin omitted)

### Community 0 - "Graph-First Codebase Lookup"
Cohesion: 0.21
Nodes (12): Concept Explanation, Graphify Hooks, Project Knowledge Graph, Graph Path Lookup, Project Graphify Workflow, Broad Graph Queries, Full Graph JSON Rewrite, Graphify Architecture Report (+4 more)

### Community 1 - "Illuminate\Database\Eloquent\Concerns\HasUuids"
Cohesion: 0.06
Nodes (13): MabarController, NotifyBookingConfirmed, AuditLog, BookingItem, BookingNotification, CourtImage, Favorite, MabarSession (+5 more)

### Community 2 - "Booking"
Cohesion: 0.08
Nodes (15): BookingController, {closure#1}(), ReserveSlots, Booking, BookingService, {closure#1}(), {closure#2}(), {closure#3}() (+7 more)

### Community 3 - "composer.json"
Cohesion: 0.04
Nodes (48): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+40 more)

### Community 4 - "Illuminate\Http\Request"
Cohesion: 0.05
Nodes (16): AccountController, AdminController, {closure#2}(), {closure#4}(), {closure#5}(), AuthController, Controller, MidtransWebhookController (+8 more)

### Community 5 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.05
Nodes (34): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}() (+26 more)

### Community 6 - "package.json"
Cohesion: 0.06
Nodes (38): dependencies, alpinejs@^3.17.6, lucide@^1.91.0, qrcode@^1.5.4, devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, @playwright/test@^1.66.0 (+30 more)

### Community 7 - "bootstrap/app.php"
Cohesion: 0.13
Nodes (6): RequireRole, DynamicQris, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 8 - "DatabaseSeeder.php"
Cohesion: 0.11
Nodes (12): DatabaseSeeder, Arsitektur, Keputusan dan batasan, Acuan mobile, Inventaris desain, Akun demo, Deployment, LapanganKu (+4 more)

### Community 11 - "AppServiceProvider.php"
Cohesion: 0.17
Nodes (6): AppServiceProvider, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 13 - "Prioritas Rendah (Low)"
Cohesion: 0.12
Nodes (15): BookingPolicy, [BUG-01] Admin Bisa Mempromosikan User Menjadi `ADMIN` Secara Permanen (Tidak Bisa Diubah Lagi), [BUG-09] Parameter Query `court` Tidak Divalidasi Kepemilikannya di Jadwal Owner, [BUG-10] Form Tambah/Edit Lapangan Kehilangan Input Saat Validasi Gagal, [BUG-11] Validasi Berjalan Sebelum Pengecekan Kepemilikan pada Update Owner, [BUG-12] Race Condition Kirim Ulasan Bisa Mengembalikan `500` Alih-alih `409`, [BUG-13] Input Tanggal di Halaman Detail Lapangan Tidak Memiliki Atribut `max`, [BUG-14] Wildcard `LIKE` Tidak Di-escape pada Pencarian Lapangan (+7 more)

### Community 15 - "Laravel Application"
Cohesion: 0.50
Nodes (3): Agent Setup, Laravel Application, Prerequisites

### Community 71 - "BookingFlowTest"
Cohesion: 0.08
Nodes (5): BookingFlowTest, ExampleTest, LoginThrottleTest, PasswordResetTest, TestCase

### Community 75 - "Payment"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#2}(), ManualPaymentController, Payment, MidtransGateway, [BUG-08] Endpoint API Admin Belum Lengkap & Data Penting Tersembunyi di `Payment`, {closure#2}()

### Community 81 - "OwnerController.php"
Cohesion: 0.08
Nodes (7): {closure#2}(), {closure#3}(), CourtController, {closure#4}(), {closure#6}(), {closure#1}(), Court

## Knowledge Gaps
- **5 isolated node(s):** `account.help-content`, `account.help-content`, `Graphify Hooks`, `Markdown Section Lookup`, `Graphify Wiki Index`
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 268 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **66 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `ProvisionDemoAccounts.php`, `Illuminate\Database\Eloquent\Concerns\HasUuids`, `Booking`, `Illuminate\Http\Request`, `BookingFlowTest`, `AuthController.php`, `UserFactory.php`, `DatabaseSeeder.php`, `AppServiceProvider.php`, `Payment`, `Prioritas Rendah (Low)`, `concurrency.php`, `PasswordResetController.php`?**
  _High betweenness centrality (0.071) - this node is a cross-community bridge._
- **Are the 2 inferred relationships involving `BookingService` (e.g. with `[BUG-03] Pembayaran Manual Kedaluwarsa yang Masih `PENDING` Menyembunyikan Peringatan di UI Admin` and `Persiapan Sebelum Mulai`) actually correct?**
  _`BookingService` has 2 INFERRED edges - model-reasoned connections that need verification._
- **What connects `account.help-content`, `account.help-content`, `Graphify Hooks` to the rest of the system?**
  _5 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Illuminate\Database\Eloquent\Concerns\HasUuids` be split into smaller, more focused modules?**
  _Cohesion score 0.06103896103896104 - nodes in this community are weakly interconnected._
- **Why does `Booking` connect `Booking` to `Illuminate\Database\Eloquent\Concerns\HasUuids`, `Illuminate\Http\Request`, `MidtransPaymentTest`, `BookingFlowTest`, `Payment`, `concurrency.php`, `Prioritas Rendah (Low)`, `OwnerController.php`?**
  _High betweenness centrality (0.064) - this node is a cross-community bridge._
- **Should `Booking` be split into smaller, more focused modules?**
  _Cohesion score 0.07923497267759563 - nodes in this community are weakly interconnected._
- **Why does `BookingService` connect `Booking` to `Illuminate\Http\Request`, `BookingFlowTest`, `Payment`, `concurrency.php`, `Prioritas Rendah (Low)`, `OwnerController.php`?**
  _High betweenness centrality (0.058) - this node is a cross-community bridge._