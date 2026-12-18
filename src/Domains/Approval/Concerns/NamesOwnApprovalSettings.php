<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Concerns;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Guardian\Domains\Approval\Models\VerifiedDestinationModel;

/**
 * A user's own opt-outs and verified destinations: always the caller's,
 * so every signed-in user may manage them. Another user's destination is
 * a 404.
 */
trait NamesOwnApprovalSettings
{
    abstract protected function argument(string $key): mixed;

    abstract protected function actor(): ?Model;

    protected function ability(): string
    {
        return 'guardian.approvals.view';
    }

    protected function self(): ?Model
    {
        return $this->actor();
    }

    protected function holder(): Authenticatable
    {
        $actor = $this->actor();

        return $actor instanceof Authenticatable ? $actor : abort(401);
    }

    protected function actorKey(): string
    {
        $key = $this->actor()?->getKey();

        return is_scalar($key) ? (string) $key : '';
    }

    protected function destination(): VerifiedDestinationModel
    {
        $id = $this->argument('destination');

        return VerifiedDestinationModel::query()->whereKey(is_scalar($id) ? (string) $id : '')->ownedBy($this->actorKey())->firstOrFail();
    }
}
