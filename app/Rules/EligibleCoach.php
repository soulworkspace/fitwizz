<?php

declare(strict_types=1);

namespace App\Rules;

use App\Actions\Coach\LinkCoach;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Value must be the email or code of an approved coach this member may link. */
final class EligibleCoach implements ValidationRule
{
    public function __construct(private readonly User $member) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $action = app(LinkCoach::class);
        $reason = $action->refusal($this->member, is_string($value) ? $action->resolveCoach($value) : null);

        if ($reason !== null) {
            $fail(__($reason));
        }
    }
}
