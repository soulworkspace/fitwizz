<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coach_profiles', function (Blueprint $table): void {
            $table->string('city', 80)->nullable()->after('location');
            $table->string('address', 255)->nullable()->after('city');
            $table->decimal('latitude', 10, 7)->nullable()->after('address');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('google_maps_url', 500)->nullable()->after('longitude');

            // Denormalised review stats (kept in sync by CoachReview events).
            $table->decimal('rating_avg', 3, 2)->default(0)->after('google_maps_url');
            $table->unsignedInteger('reviews_count')->default(0)->after('rating_avg');

            $table->index('city');
        });
    }

    public function down(): void
    {
        Schema::table('coach_profiles', function (Blueprint $table): void {
            $table->dropIndex(['city']);
            $table->dropColumn(['city', 'address', 'latitude', 'longitude', 'google_maps_url', 'rating_avg', 'reviews_count']);
        });
    }
};
