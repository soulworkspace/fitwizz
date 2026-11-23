<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name_en', 120);
            $table->string('name_ar', 120)->nullable();
            $table->string('pattern', 32);
            $table->json('primary_muscles');
            $table->json('secondary_muscles');
            $table->json('equipment');                       // ALL required; [] = bodyweight
            $table->string('level', 16);
            $table->boolean('is_low_impact')->default(true);
            $table->boolean('is_compound')->default(true);
            $table->json('contraindications');               // tags, see Exercise::TAGS
            $table->unsignedTinyInteger('default_sets')->default(3);
            $table->unsignedTinyInteger('reps_min')->nullable();
            $table->unsignedTinyInteger('reps_max')->nullable();
            $table->unsignedSmallInteger('duration_sec')->nullable(); // time-based moves
            $table->unsignedSmallInteger('rest_sec')->default(60);
            $table->json('cues');                            // {"en": [...], "ar": [...]}
            $table->string('media_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'pattern', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exercises');
    }
};
