<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Extends daily tracking with blood pressure, sleep/recovery and hydration. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blood_pressure_readings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('systolic');
            $table->unsignedSmallInteger('diastolic');
            $table->unsignedSmallInteger('pulse')->nullable();
            $table->string('category', 16);                   // see BloodPressureReading::classify()
            $table->dateTime('measured_at');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'measured_at']);
        });

        Schema::create('sleep_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('slept_on');                         // the night that ended on this morning
            $table->decimal('hours', 4, 2);
            $table->unsignedTinyInteger('quality');           // 1..5 sleep quality
            $table->unsignedTinyInteger('recovery');          // 1..5 muscle recovery / soreness-free
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'slept_on']);
        });

        Schema::create('water_intakes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('consumed_on');
            $table->unsignedSmallInteger('amount_ml');
            $table->timestamps();

            $table->index(['user_id', 'consumed_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_intakes');
        Schema::dropIfExists('sleep_logs');
        Schema::dropIfExists('blood_pressure_readings');
    }
};
