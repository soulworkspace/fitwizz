<?php

declare(strict_types=1);

namespace App\Actions\Coach;

use App\Models\CoachClientLink;
use App\Models\CoachProfile;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Member-initiated, consent-based coach link (the member's action IS the consent). */
final class LinkCoach
{
    /** Resolves an approved coach by email or coach code; null when nothing matches. */
    public function resolveCoach(string $identifier): ?User
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return null;
        }

        $query = User::query()->eligibleCoaches();

        if (str_contains($identifier, '@')) {
            return $query->where('email', mb_strtolower($identifier))->first();
        }

        $code = CoachProfile::normalizeCode($identifier);

        return $code === '' ? null : $query->whereHas('coachProfile', fn ($q) => $q->where('code', $code))->first();
    }

    /** @return string|null translation key of the reason the link is refused, or null if allowed */
    public function refusal(User $member, ?User $coach): ?string
    {
        return match (true) {
            $coach === null, ! $coach->isCoach(), ! $coach->is_active => 'app.my_coach.errors.not_found',
            $coach->id === $member->id => 'app.my_coach.errors.self',
            ! $member->isMember() => 'app.my_coach.errors.not_member',
            ! $this->acceptsClients($member, $coach) => 'app.my_coach.errors.not_accepting',
            default => null,
        };
    }

    /**
     * @param list<string> $scopes
     *
     * @throws DomainException message is a translation key
     */
    public function execute(User $member, User $coach, array $scopes, bool $replaceExisting = false): CoachClientLink
    {
        if (($reason = $this->refusal($member, $coach)) !== null) {
            throw new DomainException($reason);
        }

        $scopes = array_values(array_unique(array_intersect($scopes, CoachClientLink::SCOPES)));

        return DB::transaction(function () use ($member, $coach, $scopes, $replaceExisting): CoachClientLink {
            if ($replaceExisting) {
                $member->coachLinks()->active()->where('coach_id', '!=', $coach->id)->update(['revoked_at' => now()]);
            }

            $link = $member->coachLinks()->where('coach_id', $coach->id)->first() ?? new CoachClientLink();

            // Consent fields are deliberately not mass-assignable.
            $link->forceFill([
                'coach_id' => $coach->id,
                'client_id' => $member->id,
                'scopes' => $scopes,
                'consent_granted_at' => now(),
                'revoked_at' => null,
            ])->save();

            return $link;
        });
    }

    /** A coach who closed intake can still have scopes updated by members already linked. */
    private function acceptsClients(User $member, User $coach): bool
    {
        if ($coach->coachProfile?->accepting_clients ?? true) {
            return true;
        }

        return $member->coachLinks()->active()->where('coach_id', $coach->id)->exists();
    }
}
