<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'value', 'group', 'type', 'description'];

    protected static function booted(): void
    {
        // Admin edits from Filament take effect immediately.
        static::saved(fn () => Cache::forget('settings.all'));
        static::deleted(fn () => Cache::forget('settings.all'));
    }

    public function scopeGroup(Builder $query, string $group): void
    {
        $query->where('group', $group);
    }

    /** One cached query for all settings instead of one query per key. */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::remember('settings.all', 3600, fn () => self::query()->pluck('value', 'key')->all());

        return ($all[$key] ?? null) ?? $default;
    }

    public static function set(string $key, mixed $value, string $group = 'general', string $type = 'text', ?string $description = null): self
    {
        return self::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group, 'type' => $type, 'description' => $description],
        );
    }

    /** @return array<string, mixed> */
    public static function getUiSettings(): array
    {
        return [
            'site_name' => self::get('site_name', 'FITWISE'),
            'site_logo' => self::get('site_logo'),
            'primary_color' => self::get('primary_color', '#059669'),
            'hero_title' => self::get('hero_title'),
            'hero_subtitle' => self::get('hero_subtitle'),
            'hero_image' => self::get('hero_image'), // optional path on the public disk
            'contact_email' => self::get('contact_email'),
            'contact_phone' => self::get('contact_phone'),
            'social_instagram' => self::get('social_instagram'),
            'social_facebook' => self::get('social_facebook'),
        ];
    }
}
