<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

use Illuminate\Support\Str;

/** Translatable enum labels: lang/{ar,en}/enums.php → ['goal_type' => ['fat_loss' => '…']]. */
trait HasLabel
{
    public function label(): string
    {
        return __('enums.' . Str::snake(class_basename(static::class)) . '.' . $this->value);
    }

    /** @return array<string, string> value => label, for selects */
    public static function options(): array
    {
        return array_combine(
            array_map(static fn (self $c): string => $c->value, self::cases()),
            array_map(static fn (self $c): string => $c->label(), self::cases()),
        );
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
