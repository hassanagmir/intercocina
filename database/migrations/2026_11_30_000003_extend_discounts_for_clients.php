<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('discounts', function (Blueprint $table) {
            // Retain legacy user discounts used by orders.
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->decimal('percentage', 5, 2)->default(0)->change();
            $table->foreignId('client_id')->nullable()->index()->constrained()->cascadeOnDelete();
            $table->index('user_id');
            $table->index('family_id');
            $table->foreign('family_id')->references('id')->on('families')->cascadeOnDelete();
            $table->unique(['client_id', 'family_id']);
        });
    }

    public function down(): void
    {
        Schema::table('discounts', function (Blueprint $table) {
            $table->dropUnique(['client_id', 'family_id']);
            $table->dropForeign(['family_id']);
            $table->dropForeign(['client_id']);
            $table->dropIndex(['family_id']);
            $table->dropIndex(['user_id']);
            $table->dropColumn('client_id');
        });
        // Keep nullable user_id and decimal percentage to avoid losing data on rollback.
    }
};
