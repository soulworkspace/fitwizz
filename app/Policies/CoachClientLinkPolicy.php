<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CoachClientLink;
use App\Models\User;

final class CoachClientLinkPolicy
{
    /** Only active members link coaches; coaches can never self-assign clients. */
    public function create(User $user): bool
    {
        return $user->is_active && $user->isMember();
    }

    /** Either side of the link may view it (the member also sees the coach's full profile). */
    public function view(User $user, CoachClientLink $link): bool
    {
        return in_array($user->id, [$link->client_id, $link->coach_id], true);
    }

    /** Only the member who granted consent can revoke it. */
    public function delete(User $user, CoachClientLink $link): bool
    {
        return $user->id === $link->client_id;
    }
}
