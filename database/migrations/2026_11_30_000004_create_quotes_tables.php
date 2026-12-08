<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quote_sequences', function (Blueprint $table) {
            $table->unsignedInteger('year')->primary();
            $table->unsignedBigInteger('number')->default(0);
        });
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->string('quote_number', 30)->unique();
            $table->foreignId('client_id')->index()->constrained()->restrictOnDelete();
            $table->date('quote_date')->default(DB::raw('(CURRENT_DATE)'));
            $table->date('valid_until')->nullable();
            $table->enum('status', ['draft', 'sent', 'accepted', 'rejected', 'expired'])->default('draft')->index();
            foreach (['total_excl_tax', 'total_tax', 'total_incl_tax'] as $total) {
                $table->decimal($total, 14, 2)->default(0);
            }
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('quote_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->index()->constrained()->cascadeOnDelete();
            $table->integer('line_number');
            $table->foreignId('article_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->foreignId('tariff_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->string('reference', 50);
            $table->string('designation');
            $table->decimal('quantity', 12, 3)->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(20);
            $table->decimal('line_total', 14, 2)->default(0);
            $table->unique(['quote_id', 'line_number']);
            $table->timestamps();
        });
        // Exactly-one-source and percentage checks are enforced in QuoteLine's saving event
        // on every supported database, including SQLite.
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_lines');
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('quote_sequences');
    }
};
