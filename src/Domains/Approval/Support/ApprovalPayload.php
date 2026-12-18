<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Support;

use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;

/**
 * The approval as the gate's answers show it (criteria 2, 25, 26): what a
 * caller needs to answer it and the holder needs to see. Never the code,
 * the binding or the full destination.
 */
final class ApprovalPayload
{
    /**
     * @param  list<string>  $methods
     * @param  array<string, mixed>|null  $passkeyOptions
     * @return array<string, mixed>
     */
    public static function of(ApprovalModel $approval, array $methods = [], ?array $passkeyOptions = null): array
    {
        return array_filter([
            'id' => $approval->id,
            'action' => $approval->action,
            'status' => $approval->status->value,
            'method' => $approval->method,
            'methods' => $methods,
            'destination' => $approval->destination_masked,
            'expires_at' => $approval->expires_at->toIso8601String(),
            'title' => $approval->title,
            'summary' => $approval->summary,
            'passkey_options' => $passkeyOptions,
        ], fn (mixed $value): bool => $value !== null);
    }
}
