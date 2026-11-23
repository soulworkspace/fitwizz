<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workout_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('goal_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('safety_screening_id')->nullable()->constrained()->nullOnDelete();
            $table->string('split', 24);
            $table->string('goal_type', 24);                 // snapshot: goal may change later
            $table->string('risk_level', 16);                // snapshot of screening outcome
            $table->unsignedTinyInteger('strength_days');
            $table->unsignedTinyInteger('cardio_sessions');
            $table->string('status', 16)->default('active');
            $table->date('starts_on');
            $table->date('review_on');
            $table->unsignedTinyInteger('timeline_min_weeks');
            $table->unsignedTinyInteger('timeline_max_weeks');
            $table->unsignedTinyInteger('review_every_weeks');
            $table->string('generator_version', 8);
            $table->json('meta');
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('plan_days', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workout_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');      // ISO 1..7
            $table->string('type', 16);
            $table->string('focus', 32)->nullable();          // e.g. upper, full_body_a
            $table->unsignedSmallInteger('target_minutes')->nullable();
            $table->timestamps();

            $table->unique(['workout_plan_id', 'day_of_week']);
        });

        Schema::create('plan_day_exercises', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plan_day_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->restrictOnDelete();
            $table->foreignId('substitute_exercise_id')->nullable()->constrained('exercises')->nullOnDelete();
            $table->string('phase', 16);
            $table->unsignedTinyInteger('position');          // global order within the day
            $table->unsignedTinyInteger('sets')->nullable();
            $table->unsignedTinyInteger('reps_min')->nullable();
            $table->unsignedTinyInteger('reps_max')->nullable();
            $table->unsignedSmallInteger('duration_sec')->nullable();
            $table->unsignedSmallInteger('rest_sec')->nullable();
            $table->string('intensity', 24)->nullable();     // rir_2, zone_2, rpe_7 …
            $table->timestamps();

            $table->index(['plan_day_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_day_exercises');
        Schema::dropIfExists('plan_days');
        Schema::dropIfExists('workout_plans');
    }
};
