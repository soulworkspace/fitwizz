<?php

declare(strict_types=1);

namespace App\Http\Requests\Coach;

use App\Models\CoachClientLink;
use App\Models\User;
use App\Rules\EligibleCoach;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Single source of truth for "link a coach" input. Used directly by HTTP controllers and,
 * via rulesFor()/attributesFor(), by the Livewire components (which have no request object).
 */
final class LinkCoachRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', CoachClientLink::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return self::rulesFor($user);
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return self::attributesFor();
    }

    /** @return array<string, mixed> */
    public static function rulesFor(User $member): array
    {
        return [
            'identifier' => ['bail', 'required', 'string', 'max:255', new EligibleCoach($member)],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => ['distinct', Rule::in(CoachClientLink::SCOPES)],
            'replace' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public static function attributesFor(): array
    {
        return [
            'identifier' => __('app.my_coach.identifier'),
            'scopes' => __('app.coach_access.what_to_share'),
        ];
    }
}
