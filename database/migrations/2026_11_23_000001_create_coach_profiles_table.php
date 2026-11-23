<?php

declare(strict_types=1);

use App\Models\CoachProfile;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Public-facing coach details shown to linked members. Member↔coach linking itself stays in
 * coach_client_links (consent-based), so this migration is purely additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coach_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('code', 12)->unique();              // shareable link code
            $table->string('headline', 120)->nullable();
            $table->json('specialties')->nullable();
            $table->json('certifications')->nullable();
            $table->unsignedTinyInteger('years_experience')->nullable();
            $table->string('availability', 255)->nullable();
            $table->string('location', 160)->nullable();
            $table->boolean('accepting_clients')->default(true);
            $table->boolean('show_contact')->default(true);
            $table->timestamps();
        });

        // Backfill a profile (and code) for every existing coach.
        $coachIds = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.name', User::ROLE_COACH)
            ->where('roles.guard_name', 'web')
            ->where('model_has_roles.model_type', User::class)
            ->pluck('model_has_roles.model_id');

        foreach ($coachIds as $id) {
            DB::table('coach_profiles')->insertOrIgnore([
                'user_id' => $id,
                'code' => CoachProfile::newCode(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('coach_profiles');
    }
};
