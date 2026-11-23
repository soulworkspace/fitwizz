<?php

declare(strict_types=1);

namespace App\Actions\Coach;

use App\Models\CoachClientLink;

/** Revokes a link; the row is kept (revoked_at) so re-linking restores history cleanly. */
final class UnlinkCoach
{
    public function execute(CoachClientLink $link): void
    {
        if ($link->revoked_at === null) {
            $link->forceFill(['revoked_at' => now()])->save();
        }
    }
}
