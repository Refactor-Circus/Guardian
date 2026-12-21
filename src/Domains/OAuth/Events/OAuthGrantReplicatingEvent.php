<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthGrantModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The OAuthGrantModel `replicating` Eloquent event.
 */
final class OAuthGrantReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public OAuthGrantModel $grant) {}

    public function model(): Model
    {
        return $this->grant;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
