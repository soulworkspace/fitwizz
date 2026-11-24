<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Paid membership. A subscription becoming active sets users.plan_tier / plan_tier_expires_at,
 * so the existing Entitlements service keeps working unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('name_ar', 80);
            $table->string('name_en', 80);
            $table->string('tier', 16);                        // PlanTier value granted (premium / coach)
            $table->unsignedInteger('price_dzd');
            $table->decimal('price_usd', 8, 2)->nullable();    // Stripe (card) price
            $table->unsignedSmallInteger('duration_days');
            $table->json('highlights')->nullable();            // {"ar": [...], "en": [...]}
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('plans')->restrictOnDelete();
            $table->string('status', 16)->default('pending');  // pending|active|expired|cancelled|rejected
            $table->string('payment_method', 16);              // chargily|stripe|ccp|baridimob
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('DZD');
            $table->string('provider_ref', 191)->nullable();   // checkout id / session id
            $table->string('payer_name', 120)->nullable();     // manual transfers
            $table->string('transfer_ref', 120)->nullable();   // receipt / transaction number
            $table->string('receipt_path')->nullable();        // private "local" disk
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('admin_note', 500)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'ends_at']);
            $table->index(['payment_method', 'provider_ref']);
        });

        $now = now();
        DB::table('plans')->insert([
            [
                'slug' => 'pro-monthly', 'name_ar' => 'برو - شهري', 'name_en' => 'Pro - Monthly', 'tier' => 'premium',
                'price_dzd' => 1500, 'price_usd' => 7.99, 'duration_days' => 30, 'is_featured' => false, 'is_active' => true,
                'sort' => 1, 'highlights' => null, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'slug' => 'pro-quarterly', 'name_ar' => 'برو - 3 أشهر', 'name_en' => 'Pro - 3 months', 'tier' => 'premium',
                'price_dzd' => 4000, 'price_usd' => 19.99, 'duration_days' => 90, 'is_featured' => true, 'is_active' => true,
                'sort' => 2, 'highlights' => null, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'slug' => 'pro-yearly', 'name_ar' => 'برو - سنوي', 'name_en' => 'Pro - Yearly', 'tier' => 'premium',
                'price_dzd' => 14000, 'price_usd' => 69.99, 'duration_days' => 365, 'is_featured' => false, 'is_active' => true,
                'sort' => 3, 'highlights' => null, 'created_at' => $now, 'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plans');
    }
};
