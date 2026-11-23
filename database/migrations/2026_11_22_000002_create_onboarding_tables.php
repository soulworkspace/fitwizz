<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->date('birth_date');
            $table->string('sex', 8)->nullable();
            $table->unsignedSmallInteger('height_cm');
            $table->decimal('weight_kg', 5, 1);
            $table->string('activity_level', 16);
            $table->string('experience_level', 16)->index();
            $table->string('training_location', 16);
            $table->json('equipment');                       // list<Equipment>; bodyweight implied
            $table->string('country_code', 2)->nullable();
            $table->string('timezone', 64)->default('Africa/Algiers');
            $table->timestamps();
        });

        Schema::create('goals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 24);
            $table->boolean('is_primary')->default(true);
            $table->string('status', 16)->default('active');
            $table->string('notes', 500)->nullable();
            $table->date('started_on');
            $table->date('review_on')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_primary', 'status']);
        });

        Schema::create('safety_screenings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('answers');                         // raw questionnaire (audit trail)
            $table->string('risk_level', 16)->index();
            $table->boolean('referral_required')->default(false);
            $table->json('flags');                           // reason codes, e.g. ["symptom.chest_pain"]
            $table->json('contraindications');               // exercise tags to exclude
            $table->boolean('supplements_restricted')->default(false);
            $table->boolean('is_minor')->default(false);
            $table->timestamp('screened_at');
            $table->timestamp('expires_at');
            $table->timestamp('clinician_cleared_at')->nullable();
            $table->foreignId('cleared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'screened_at']);
        });

        Schema::create('preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('diet_type', 24)->default('omnivore');
            $table->json('allergies');
            $table->json('avoided_foods');
            $table->json('training_days');                   // ISO days 1 (Mon) … 7 (Sun)
            $table->unsignedTinyInteger('session_minutes')->default(45);
            $table->string('budget', 16)->default('medium');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preferences');
        Schema::dropIfExists('safety_screenings');
        Schema::dropIfExists('goals');
        Schema::dropIfExists('profiles');
    }
};
