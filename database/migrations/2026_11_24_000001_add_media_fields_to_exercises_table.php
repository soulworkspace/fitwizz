<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Visual library: demo video (link or upload), target-muscle image, bilingual instructions. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table): void {
            $table->string('video_url', 500)->nullable()->after('media_url');   // YouTube / Vimeo / direct .mp4
            $table->string('video_path')->nullable()->after('video_url');       // uploaded file (public disk)
            $table->string('muscle_image')->nullable()->after('video_path');    // anatomy image (public disk)
            $table->text('instructions_en')->nullable()->after('muscle_image');
            $table->text('instructions_ar')->nullable()->after('instructions_en');
            $table->text('common_mistakes_en')->nullable()->after('instructions_ar');
            $table->text('common_mistakes_ar')->nullable()->after('common_mistakes_en');
            $table->unsignedTinyInteger('difficulty')->default(2)->after('level'); // 1 (easy) .. 5 (very hard)
        });
    }

    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table): void {
            $table->dropColumn([
                'video_url', 'video_path', 'muscle_image', 'instructions_en', 'instructions_ar',
                'common_mistakes_en', 'common_mistakes_ar', 'difficulty',
            ]);
        });
    }
};
