<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workout_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_day_id')->nullable()->constrained()->nullOnDelete();
            $table->date('performed_on');
            $table->unsignedSmallInteger('duration_min')->nullable();
            $table->unsignedTinyInteger('rpe')->nullable();  // 1..10 session effort
            $table->boolean('pain_reported')->default(false);
            $table->string('pain_location', 32)->nullable();
            $table->string('notes', 1000)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'performed_on']);
        });

        Schema::create('set_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workout_log_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('set_number');
            $table->unsignedSmallInteger('reps')->nullable();
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->unsignedSmallInteger('duration_sec')->nullable();
            $table->timestamps();

            $table->index(['workout_log_id', 'exercise_id']);
            $table->index('exercise_id');
        });

        Schema::create('personal_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->foreignId('set_log_id')->nullable()->constrained()->nullOnDelete();
            $table->string('metric', 24);
            $table->decimal('value', 8, 2);
            $table->date('achieved_on');
            $table->timestamps();

            $table->unique(['user_id', 'exercise_id', 'metric']);
        });

        Schema::create('body_measurements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('measured_on');
            $table->decimal('weight_kg', 5, 1)->nullable();
            $table->decimal('waist_cm', 5, 1)->nullable();
            $table->decimal('hip_cm', 5, 1)->nullable();
            $table->decimal('body_fat_pct', 4, 1)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'measured_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('body_measurements');
        Schema::dropIfExists('personal_records');
        Schema::dropIfExists('set_logs');
        Schema::dropIfExists('workout_logs');
    }
};
