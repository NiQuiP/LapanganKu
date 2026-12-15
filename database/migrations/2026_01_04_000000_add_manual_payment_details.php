<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->text('payment_details')->nullable();
            $table->string('instruction_digest', 64)->nullable()->unique();
            $table->string('payer_reference', 120)->nullable();
            $table->string('verified_reference', 120)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['verified_reference']);
            $table->dropUnique(['instruction_digest']);
            $table->dropColumn(['payment_details', 'payer_reference', 'verified_reference', 'instruction_digest']);
        });
    }
};
