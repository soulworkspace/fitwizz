<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16);
            $table->time('time_of_day');                     // user's local time (profile timezone)
            $table->json('days');                            // ISO days
            $table->string('channel', 16)->default('push');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'time_of_day']);     // scheduler scan
            $table->index(['user_id', 'type']);
        });

        Schema::create('reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workout_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('locale', 2);
            $table->string('disk', 32)->default('local');
            $table->string('path');
            $table->json('snapshot');                        // data used to render (reproducible)
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->index(['user_id', 'generated_at']);
        });

        Schema::create('coach_client_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('coach_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->json('scopes');                          // plans, logs, progress, screening
            $table->timestamp('consent_granted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['coach_id', 'client_id']);
            $table->index('client_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coach_client_links');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('reminders');
    }
};
