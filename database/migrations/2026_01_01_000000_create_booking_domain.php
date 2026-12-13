<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('CUSTOMER')->index();
            $table->boolean('is_active')->default(true);
            $table->string('phone', 30)->nullable();
        });

        Schema::create('venues', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('name');
            $table->string('address');
            $table->text('description');
            $table->string('status')->default('PENDING');
            $table->timestamps();
        });

        Schema::create('sport_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('courts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('venue_id')->constrained('venues')->restrictOnDelete();
            $table->foreignUuid('sport_type_id')->constrained('sport_types')->restrictOnDelete();
            $table->string('name');
            $table->text('description');
            $table->unsignedInteger('price_per_hour');
            $table->boolean('is_active')->default(true);
            $table->json('facilities');
            $table->timestamps();
        });

        Schema::create('court_images', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('court_id')->constrained('courts')->restrictOnDelete();
            $table->string('image_url');
            $table->unsignedInteger('sort_order');
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->string('booking_code')->unique();
            $table->string('status')->default('PENDING');
            $table->unsignedInteger('total_price');
            $table->dateTime('expires_at');
            $table->string('idempotency_key');
            $table->unique(['user_id', 'idempotency_key']);
            $table->index(['status', 'expires_at']);
            $table->timestamps();
        });

        Schema::create('time_slots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('court_id')->constrained('courts')->restrictOnDelete();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->unsignedInteger('price');
            $table->string('status')->default('AVAILABLE');
            $table->foreignUuid('held_by_booking_id')->nullable()->constrained('bookings')->restrictOnDelete();
            $table->dateTime('hold_expires_at')->nullable();
            $table->unique(['court_id', 'start_at']);
            $table->timestamps();
        });

        Schema::create('booking_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->foreignUuid('slot_id')->constrained('time_slots')->restrictOnDelete();
            $table->unsignedInteger('price');
            $table->unique(['booking_id', 'slot_id']);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->unsignedInteger('amount');
            $table->string('method');
            $table->string('provider');
            $table->string('reference')->unique();
            $table->string('status')->default('PENDING');
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->unsignedInteger('rating');
            $table->text('comment');
            $table->unique(['booking_id']);
            $table->timestamps();
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('court_id')->constrained('courts')->restrictOnDelete();
            $table->unique(['user_id', 'court_id']);
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->string('message');
            $table->dateTime('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->string('action');
            $table->string('subject_id');
            $table->json('context');
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE payments ADD paid_booking_id CHAR(36) GENERATED ALWAYS AS (CASE WHEN status = 'PAID' THEN booking_id ELSE NULL END) STORED, ADD UNIQUE (paid_booking_id)");
            DB::statement("ALTER TABLE time_slots ADD CONSTRAINT valid_slot_time CHECK (TIMESTAMPDIFF(SECOND, start_at, end_at) = 3600 AND MINUTE(start_at) = 0 AND SECOND(start_at) = 0), ADD CONSTRAINT valid_slot_hold CHECK ((status = 'AVAILABLE' OR status = 'BLOCKED') AND held_by_booking_id IS NULL AND hold_expires_at IS NULL OR status = 'HELD' AND held_by_booking_id IS NOT NULL AND hold_expires_at IS NOT NULL OR status = 'BOOKED' AND held_by_booking_id IS NOT NULL AND hold_expires_at IS NULL)");
            DB::statement('ALTER TABLE reviews ADD CONSTRAINT valid_review_rating CHECK (rating BETWEEN 1 AND 5)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('booking_items');
        Schema::dropIfExists('time_slots');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('court_images');
        Schema::dropIfExists('courts');
        Schema::dropIfExists('sport_types');
        Schema::dropIfExists('venues');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role', 'is_active', 'phone']));
    }
};
