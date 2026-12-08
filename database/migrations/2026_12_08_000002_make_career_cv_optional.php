<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('career_applications', function (Blueprint $table) {
            $table->string('cv_path')->nullable()->change();
            $table->string('cv_original_name')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Preserve applications without a CV when restoring the original non-null schema.
        DB::table('career_applications')->whereNull('cv_path')->update(['cv_path' => '']);
        DB::table('career_applications')->whereNull('cv_original_name')->update(['cv_original_name' => '']);
        Schema::table('career_applications', function (Blueprint $table) {
            $table->string('cv_path')->default('')->nullable(false)->change();
            $table->string('cv_original_name')->default('')->nullable(false)->change();
        });
    }
};
