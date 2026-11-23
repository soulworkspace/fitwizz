<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Removes the marketplace domain (ads / stores / cart / orders) replaced by FITWIZZ.
 * Safe whether or not the legacy migrations ran (dropIfExists, children first).
 * Irreversible by design: the marketplace code is no longer part of the app.
 */
return new class extends Migration
{
    private const TABLES = [
        'order_status_histories', 'orders', 'favorites', 'featured_ads', 'messages',
        'ad_attributes', 'attributes', 'ad_images', 'ads', 'categories', 'stores', 'staff_invitations',
    ];

    public function up(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Intentionally empty.
    }
};
