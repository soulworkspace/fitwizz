<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Coach ↔ member private chat + video-call rooms. (The legacy `messages` table belonged to the marketplace.) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('coach_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->unique(['coach_id', 'member_id']);
            $table->index(['member_id', 'last_message_at']);
        });

        Schema::create('chat_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 16)->default('text');       // text | image | call
            $table->text('body')->nullable();
            $table->string('image_path')->nullable();          // private "local" disk
            $table->foreignId('video_call_id')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'id']);
            $table->index(['conversation_id', 'sender_id', 'read_at']);
        });

        Schema::create('video_calls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('started_by')->constrained('users')->cascadeOnDelete();
            $table->string('provider', 16)->default('jitsi');
            $table->string('room_name', 80)->unique();         // long random, unguessable
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'ended_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_calls');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('conversations');
    }
};
