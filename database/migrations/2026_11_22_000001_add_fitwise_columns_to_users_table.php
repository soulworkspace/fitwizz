<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('locale', 2)->default('ar')->after('email');
            $table->string('plan_tier', 16)->default('free')->after('locale')->index();
            $table->timestamp('plan_tier_expires_at')->nullable()->after('plan_tier');
            $table->timestamp('onboarded_at')->nullable()->after('plan_tier_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['plan_tier']);
            $table->dropColumn(['locale', 'plan_tier', 'plan_tier_expires_at', 'onboarded_at']);
        });
    }
};
