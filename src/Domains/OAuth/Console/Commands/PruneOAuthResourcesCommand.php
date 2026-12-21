<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Console\Commands;

use Illuminate\Console\Command;
use RefactorCircus\Guardian\Domains\OAuth\Passport\ResourceBindings;

/**
 * Deletes the resource indicators bound to authorization codes and access
 * tokens that have expired (`oauth_token_resources`). Guardian schedules it
 * daily while its authorization server is on (`guardian.oauth.prune.schedule`).
 */
final class PruneOAuthResourcesCommand extends Command
{
    protected $signature = 'guardian:prune-oauth-resources';

    protected $description = 'Delete the resource bindings of expired OAuth codes and access tokens';

    public function handle(ResourceBindings $bindings): int
    {
        $pruned = $bindings->prune(now());

        $this->components->info("Pruned {$pruned} expired OAuth resource binding(s).");

        return self::SUCCESS;
    }
}
