<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\TwoFactor\Data;

/**
 * What a one-time code message says besides the code: what the code is for
 * (`title`), the lines the person must see before using it (`lines`, such as
 * an amount and a payee, PSD2's dynamic linking) and how long it lasts. The
 * code itself is never part of it.
 */
final readonly class OneTimeCodeMessage
{
    /**
     * @param  array<string, string>  $lines  label => value
     */
    public function __construct(
        public string $title,
        public array $lines = [],
        public int $minutes = 10,
    ) {}

    /**
     * The lines as one sentence for a text: `Amount: 12.00; Payee: Ada`.
     */
    public function summary(int $limit = 200): string
    {
        $parts = [];

        foreach ($this->lines as $label => $value) {
            $parts[] = $label.': '.$value;
        }

        $summary = implode('; ', $parts);

        return mb_strlen($summary) > $limit ? mb_substr($summary, 0, $limit - 1).'…' : $summary;
    }
}
