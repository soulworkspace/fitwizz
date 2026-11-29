<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Multimodal AI coach: voice commands, nutrition log (voice / photo / text) and camera body scans.
 * All audio and photos live on the PRIVATE "local" disk and are streamed through AiMediaController
 * after an ownership check (body photos and voice recordings must never be publicly guessable URLs).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_voice_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('input_type', 16);                  // voice | text | meal_photo | meal_text | body_scan
            $table->string('audio_path')->nullable();          // voice_logs/{user_id}/....wav (local disk)
            $table->string('audio_mime', 40)->nullable();
            $table->unsignedSmallInteger('duration_sec')->nullable();
            $table->text('transcript')->nullable();            // what the user said / typed
            $table->string('transcript_lang', 8)->nullable();  // ar | en | other
            $table->text('translation')->nullable();           // AR <-> EN
            $table->json('actions')->nullable();               // intents + structured data returned by Gemini
            $table->json('results')->nullable();               // what the server actually saved / did
            $table->text('reply_text')->nullable();            // spoken answer
            $table->string('status', 12)->default('ok');       // ok | failed | limited
            $table->string('error', 255)->nullable();
            $table->string('model', 60)->nullable();
            $table->unsignedInteger('tokens')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['input_type', 'created_at']);
        });

        Schema::create('meal_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ai_voice_log_id')->nullable()->constrained('ai_voice_logs')->nullOnDelete();
            $table->string('meal_type', 12);                   // breakfast | lunch | dinner | snack
            $table->text('description');
            $table->string('voice_audio_path')->nullable();
            $table->string('meal_image_path')->nullable();
            $table->unsignedSmallInteger('calories')->default(0);
            $table->decimal('protein_g', 6, 1)->default(0);
            $table->decimal('carbs_g', 6, 1)->default(0);
            $table->decimal('fats_g', 6, 1)->default(0);
            $table->json('items')->nullable();                 // per-food estimates
            $table->string('confidence', 8)->nullable();       // low | medium | high
            $table->string('source', 12)->default('manual');   // voice | photo | text | manual
            $table->text('ai_advice')->nullable();
            $table->dateTime('logged_at');
            $table->timestamps();

            $table->index(['user_id', 'logged_at']);
        });

        Schema::create('body_scans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('front_image_path');
            $table->string('side_image_path');
            $table->string('back_image_path')->nullable();
            $table->decimal('weight_kg', 5, 1)->nullable();
            $table->decimal('body_fat_pct_estimate', 4, 1)->nullable();
            $table->json('ai_analysis_json')->nullable();
            $table->text('ai_feedback_text')->nullable();
            $table->unsignedSmallInteger('recommended_calories')->nullable();
            $table->string('status', 12)->default('pending');  // pending | analyzed | failed
            $table->dateTime('scanned_at');
            $table->timestamps();

            $table->index(['user_id', 'scanned_at']);
        });

        // Daily nutrition targets: computed by default, adjusted by the AI after a body scan.
        Schema::table('profiles', function (Blueprint $table): void {
            $table->unsignedSmallInteger('calorie_target_kcal')->nullable();
            $table->unsignedSmallInteger('protein_target_g')->nullable();
            $table->timestamp('targets_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table): void {
            $table->dropColumn(['calorie_target_kcal', 'protein_target_g', 'targets_updated_at']);
        });
        Schema::dropIfExists('body_scans');
        Schema::dropIfExists('meal_logs');
        Schema::dropIfExists('ai_voice_logs');
    }
};
