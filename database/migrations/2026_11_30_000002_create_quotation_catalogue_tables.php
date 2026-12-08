<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_categories', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->foreignId('parent_id')->nullable()->index()->constrained('article_categories')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->string('designation');
            $table->string('name', 150)->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('color')->nullable();
            foreach (['height', 'width', 'depth', 'thickness'] as $dimension) {
                $table->decimal($dimension, 10, 2)->nullable();
            }
            $table->string('edge_banding', 100)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('family_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->index()->constrained('article_categories')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('tariffs', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('reference', 50)->unique();
            $table->string('type', 50);
            $table->string('designation');
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->string('title', 150);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
        Schema::dropIfExists('tariffs');
        Schema::dropIfExists('articles');
        Schema::dropIfExists('article_categories');
    }
};
