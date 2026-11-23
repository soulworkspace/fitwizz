<?php

declare(strict_types=1);

namespace App\Actions\Safety;

use App\Models\SafetyScreening;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/** Staff-only: records that a clinician cleared a referral. Plans then build at Caution level. */
final class RecordClinicianClearance
{
    public function execute(User $staff, SafetyScreening $screening): SafetyScreening
    {
        Gate::forUser($staff)->authorize('clear', $screening);

        $screening->forceFill([
            'clinician_cleared_at' => now(),
            'cleared_by' => $staff->id,
        ])->save();

        return $screening;
    }
}
