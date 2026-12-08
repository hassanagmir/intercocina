<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_tariff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('tariff_id')->index()->constrained()->cascadeOnDelete();
            $table->unique(['article_id', 'tariff_id']);
        });
        Schema::table('quote_lines', function (Blueprint $table) {
            $table->string('tariff_reference', 50)->nullable();
            $table->string('tariff_designation')->nullable();
            foreach (['height', 'width', 'depth', 'thickness'] as $dimension) {
                $table->decimal($dimension, 10, 2)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('quote_lines', fn (Blueprint $table) => $table->dropColumn(['tariff_reference', 'tariff_designation', 'height', 'width', 'depth', 'thickness']));
        Schema::dropIfExists('article_tariff');
    }
};
