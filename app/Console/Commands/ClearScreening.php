<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Safety\RecordClinicianClearance;
use App\Models\SafetyScreening;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Command;

/** Staff tool until the clinician dashboard ships: php artisan fitwizz:clear-screening 12 --staff=dr@x.com */
final class ClearScreening extends Command
{
    protected $signature = 'fitwizz:clear-screening {screening : Screening ID} {--staff= : Email listed in FITWIZZ_CLINICAL_STAFF}';

    protected $description = 'Record clinician clearance for a referral screening';

    public function handle(RecordClinicianClearance $action): int
    {
        $screening = SafetyScreening::query()->find($this->argument('screening'));
        $staff = User::query()->where('email', (string) $this->option('staff'))->first();

        if ($screening === null || $staff === null) {
            $this->error('Screening or staff user not found.');

            return self::FAILURE;
        }

        try {
            $action->execute($staff, $screening);
        } catch (AuthorizationException) {
            $this->error('Not allowed: staff must be in FITWIZZ_CLINICAL_STAFF, not the screened user, and the screening must be an uncleared referral.');

            return self::FAILURE;
        }

        $this->info("Screening #{$screening->id} cleared. The user can now generate a conservative plan.");

        return self::SUCCESS;
    }
}
