<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CoachProfile extends Model
{
    /** Unambiguous alphabet (no 0/O/1/I) so codes are easy to read aloud or type. */
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const CODE_LENGTH = 8;

    /** `code`, `user_id` and rating stats are system-assigned and never mass-assignable. */
    protected $fillable = [
        'headline', 'specialties', 'certifications', 'years_experience',
        'availability', 'location', 'accepting_clients', 'show_contact',
        'city', 'address', 'latitude', 'longitude', 'google_maps_url',
    ];

    protected function casts(): array
    {
        return [
            'specialties' => 'array',
            'certifications' => 'array',
            'years_experience' => 'integer',
            'accepting_clients' => 'boolean',
            'show_contact' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'rating_avg' => 'float',
            'reviews_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Reviews are keyed by the coach's user id. */
    public function reviews(): HasMany
    {
        return $this->hasMany(CoachReview::class, 'coach_id', 'user_id');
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

    /* ---------------------------------------------------------------
     | Ratings
     |--------------------------------------------------------------- */

    public static function recalculateRatingFor(int $coachId): void
    {
        $stats = CoachReview::query()->where('coach_id', $coachId)->visible()
            ->selectRaw('COUNT(*) as c, COALESCE(AVG(rating), 0) as a')
            ->first();

        static::query()->where('user_id', $coachId)->update([
            'reviews_count' => (int) ($stats->c ?? 0),
            'rating_avg' => round((float) ($stats->a ?? 0), 2),
        ]);
    }

    /* ---------------------------------------------------------------
     | Location
     |--------------------------------------------------------------- */

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function hasMapLocation(): bool
    {
        return $this->hasCoordinates() || filled($this->address) || filled($this->google_maps_url);
    }

    private function mapQuery(): string
    {
        return $this->hasCoordinates()
            ? $this->latitude . ',' . $this->longitude
            : trim(implode(', ', array_filter([$this->address, $this->city])));
    }

    /** Key-less Google Maps embed (interactive: pan / zoom / open in Maps). */
    public function mapEmbedUrl(): ?string
    {
        $q = $this->mapQuery();

        return $q === '' ? null : 'https://maps.google.com/maps?q=' . rawurlencode($q) . '&z=15&output=embed';
    }

    /** Turn-by-turn directions from the member's current position. */
    public function directionsUrl(): ?string
    {
        $q = $this->mapQuery();
        if ($q !== '') {
            return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($q);
        }

        return $this->google_maps_url ?: null;
    }
}
