<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Methods;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalAnswer;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalChallenge;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalCodePolicy;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalTarget;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalCodes;
use RefactorCircus\Guardian\Domains\Approval\Services\HolderDestinations;
use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\DescribedOneTimeCodeChannel;
use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\OneTimeCodeChannel;
use RefactorCircus\Guardian\Domains\TwoFactor\Data\OneTimeCodeMessage;
use RefactorCircus\Guardian\Domains\TwoFactor\Exceptions\OneTimeCodeDeliveryException;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\Mask;

/**
 * An approval method that sends a code (criterion 14): to the holder's
 * first usable destination of its type, through a channel that states the
 * transaction (W-8). The channel is looked up on every call, so a binding
 * replaced later still answers.
 */
trait SendsApprovalCodes
{
    public function __construct(
        private readonly ApprovalCodes $codes,
        private readonly HolderDestinations $destinations,
    ) {}

    abstract public function name(): string;

    public function target(Authenticatable $holder): ?ApprovalTarget
    {
        if (! $this->usable()) {
            return null;
        }

        $channel = $this->channel();

        if (! $channel instanceof DescribedOneTimeCodeChannel || ! $channel->supports($this->name())) {
            return null;
        }

        $destination = $this->destinations->first($holder, $this->name());

        return $destination === null ? null : new ApprovalTarget($destination);
    }

    public function start(ApprovalModel $approval, Authenticatable $holder, ApprovalTarget $target, ApprovalCodePolicy $policy): ApprovalChallenge
    {
        $channel = $this->channel();

        if (! $channel instanceof DescribedOneTimeCodeChannel || $target->destination === null) {
            throw OneTimeCodeDeliveryException::smsFailed('No channel can state what this code approves.');
        }

        $code = $this->codes->issue($approval, $policy);

        $channel->sendDescribed($holder, $this->name(), $target->destination, $code, new OneTimeCodeMessage(
            title: $approval->title,
            lines: $approval->summary,
            minutes: max((int) ceil(now()->diffInSeconds($approval->expires_at, true) / 60), 1),
        ));

        return new ApprovalChallenge(destination: Mask::destination($target->destination));
    }

    public function verify(ApprovalModel $approval, Authenticatable $holder, ApprovalAnswer $answer): bool
    {
        return $answer->code !== null && $this->codes->matches($approval, $answer->code);
    }

    /**
     * The bound channel, looked up each time so a later binding answers.
     */
    private function channel(): OneTimeCodeChannel
    {
        return app(OneTimeCodeChannel::class);
    }

    /**
     * Whether this install lets the method approve at all.
     */
    abstract protected function usable(): bool;
}
