<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthClientModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The OAuthClientModel `replicating` Eloquent event.
 */
final class OAuthClientReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public OAuthClientModel $client) {}

    public function model(): Model
    {
        return $this->client;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
