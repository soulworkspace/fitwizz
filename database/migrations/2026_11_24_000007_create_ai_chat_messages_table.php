<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_chat_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 12);                      // user | assistant
            $table->text('content');
            $table->string('provider', 16)->nullable();
            $table->unsignedInteger('tokens')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'role', 'created_at']); // daily quota counts
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_chat_messages');
    }
};
