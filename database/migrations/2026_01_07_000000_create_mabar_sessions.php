<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mabar_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('guest_limit');
            $table->timestamps();
        });

        Schema::create('mabar_participants', function (Blueprint $table) {
            $table->foreignUuid('mabar_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['mabar_session_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mabar_participants');
        Schema::dropIfExists('mabar_sessions');
    }
};
