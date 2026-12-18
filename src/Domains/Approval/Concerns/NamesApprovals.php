<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Concerns;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;

/**
 * Finds the approval a request names: any (staff, with
 * `guardian.approvals.view`), the caller's own as holder, or one the caller
 * holds or asked for. Another holder's approval is a 404, never a 403, so
 * ids reveal nothing.
 */
trait NamesApprovals
{
    private ?ApprovalModel $namedApproval = null;

    abstract protected function argument(string $key): mixed;

    abstract protected function actor(): ?Model;

    protected function ability(): string
    {
        return 'guardian.approvals.view';
    }

    protected function approval(): ApprovalModel
    {
        return $this->namedApproval ??= ApprovalModel::query()->whereKey($this->approvalId())->firstOrFail();
    }

    /**
     * The named approval, held by the caller.
     */
    protected function ownApproval(): ApprovalModel
    {
        return $this->namedApproval ??= ApprovalModel::query()->whereKey($this->approvalId())->heldBy($this->actorKey())->firstOrFail();
    }

    /**
     * The named approval, held or asked for by the caller.
     */
    protected function approvalHeldOrAsked(): ApprovalModel
    {
        return $this->namedApproval ??= ApprovalModel::query()->whereKey($this->approvalId())
            ->where(fn (Builder $query): Builder => $query->where('holder_id', $this->actorKey())->orWhere('actor_id', $this->actorKey()))
            ->firstOrFail();
    }

    /**
     * Whether the named approval exists and the caller holds it, without
     * failing on an unknown id (authorization runs before the lookup).
     */
    protected function holdsNamedApproval(): bool
    {
        return $this->actorKey() !== '' && ApprovalModel::query()->whereKey($this->approvalId())->heldBy($this->actorKey())->exists();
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

    private function approvalId(): string
    {
        $id = $this->argument('approval');

        return is_scalar($id) ? (string) $id : '';
    }
}
