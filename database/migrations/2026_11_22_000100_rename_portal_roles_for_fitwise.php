<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Domain shift: buyer → member (athletes), seller → coach (coach / gym).
 * Renames in place so existing role assignments are preserved.
 */
return new class extends Migration
{
    private const MAP = ['buyer' => 'member', 'seller' => 'coach'];

    public function up(): void
    {
        $this->rename(self::MAP);
    }

    public function down(): void
    {
        $this->rename(array_flip(self::MAP));
    }

    /** @param array<string, string> $map */
    private function rename(array $map): void
    {
        $table = config('permission.table_names.roles', 'roles');
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach ($map as $from => $to) {
            $exists = DB::table($table)->where('name', $to)->where('guard_name', 'web')->exists();
            if (! $exists) {
                DB::table($table)->where('name', $from)->where('guard_name', 'web')->update(['name' => $to]);
            }
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
