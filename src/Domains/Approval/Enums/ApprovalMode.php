<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Enums;

/**
 * What an approval policy asks of an action (D-002): `required` (always an
 * approval, opt-outs ignored), `optional_opt_out` (an approval unless the
 * holder opted out) or `off` (no approval).
 */
enum ApprovalMode: string
{
    case Required = 'required';
    case OptionalOptOut = 'optional_opt_out';
    case Off = 'off';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $mode): string => $mode->value, self::cases());
    }

    /**
     * How much the mode protects: the most restrictive of several wins.
     */
    public function rank(): int
    {
        return match ($this) {
            self::Required => 2,
            self::OptionalOptOut => 1,
            self::Off => 0,
        };
    }
}
