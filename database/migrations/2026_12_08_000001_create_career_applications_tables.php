<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('career_applications', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email', 191)->index();
            $table->string('phone', 30);
            $table->string('city', 100);
            foreach (['arabic', 'french', 'english', 'spanish'] as $language) {
                $table->string('lang_'.$language, 2)->nullable();
            }
            $table->string('cv_path');
            $table->string('cv_original_name');
            $table->timestamp('consent_at');
            $table->ipAddress('ip_address')->nullable();
            $table->enum('status', ['new', 'reviewed', 'shortlisted', 'rejected'])->default('new')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('created_at');
            $table->softDeletes();
        });
        Schema::create('career_application_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('career_application_id')->constrained()->cascadeOnDelete();
            $table->string('company', 150);
            $table->unsignedSmallInteger('months');
            $table->timestamps();
        });
        Schema::create('career_application_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('career_application_id')->constrained()->cascadeOnDelete();
            $table->string('level');
            $table->string('speciality', 150)->index();
            $table->unsignedSmallInteger('year')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('career_application_educations');
        Schema::dropIfExists('career_application_experiences');
        Schema::dropIfExists('career_applications');
    }
};
