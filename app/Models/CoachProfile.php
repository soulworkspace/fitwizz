<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoachProfile extends Model
{
    /** Unambiguous alphabet (no 0/O/1/I) so codes are easy to read aloud or type. */
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const CODE_LENGTH = 8;

    /** `code` and `user_id` are system-assigned and never mass-assignable. */
    protected $fillable = [
        'headline', 'specialties', 'certifications', 'years_experience',
        'availability', 'location', 'accepting_clients', 'show_contact',
    ];

    protected function casts(): array
    {
        return [
            'specialties' => 'array',
            'certifications' => 'array',
            'years_experience' => 'integer',
            'accepting_clients' => 'boolean',
            'show_contact' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Returns the coach's profile, creating it (with a fresh code) on first access. */
    public static function forCoach(User $coach): self
    {
        $profile = static::query()->firstWhere('user_id', $coach->id);
        if ($profile !== null) {
            return $profile;
        }

        $profile = new static();
        $profile->forceFill(['user_id' => $coach->id, 'code' => self::newCode()])->save();

        return $profile->refresh();
    }

    public static function normalizeCode(string $code): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));
    }

    public static function newCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }
}
