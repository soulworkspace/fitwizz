<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coach_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('coach_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');            // 1..5
            $table->text('comment')->nullable();
            $table->boolean('is_visible')->default(true);     // admin moderation
            $table->timestamps();

            $table->unique(['coach_id', 'member_id']);        // one review per member, editable
            $table->index(['coach_id', 'is_visible']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coach_reviews');
    }
};
