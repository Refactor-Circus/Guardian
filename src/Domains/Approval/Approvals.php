<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalDefinition;
use RefactorCircus\Guardian\Domains\Approval\Contracts\ApprovalMethod;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalAnswer;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalException;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\InvalidApprovalDefinitionException;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalDefinitions;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalGate;
use RefactorCircus\Guardian\Domains\Approval\Services\ApprovalMethods;

/**
 * The public entry point of action approvals (D-001, criterion 33):
 * register what needs approval, add methods, and run a protected action.
 *
 *     Approvals::define(ChangePayoutAccount::class);
 *
 *     return Approvals::run('payouts.account.change', $user, $request->validated(),
 *         fn () => $this->changeAccount($user, $request->validated()),
 *         ApprovalAnswer::fromRequest($request), $request->user());
 *
 * `run()` answers the work's result, or throws an `ApprovalException`
 * (a 403 `approval_required` with the approval to answer, or a refusal)
 * that renders as an RFC 9457 problem document.
 */
final class Approvals
{
    public function __construct(
        private readonly ApprovalDefinitions $definitions,
        private readonly ApprovalMethods $methods,
        private readonly ApprovalGate $gate,
    ) {}

    /**
     * Register an action that needs approval.
     *
     * @param  ApprovalDefinition|class-string<ApprovalDefinition>  $definition
     *
     * @throws InvalidApprovalDefinitionException
     */
    public function define(ApprovalDefinition|string $definition): ApprovalDefinition
    {
        return $this->definitions->register($definition);
    }

    /**
     * Add (or replace) an approval method by name.
     *
     * @param  ApprovalMethod|class-string<ApprovalMethod>  $method
     */
    public function method(string $name, ApprovalMethod|string $method): void
    {
        $this->methods->register($name, $method);
    }

    /**
     * The registered action keys, sorted.
     *
     * @return list<string>
     */
    public function definitions(): array
    {
        return $this->definitions->keys();
    }

    /**
     * Run `$work` once its holder approved exactly this action.
     *
     * @template TResult
     *
     * @param  array<string, mixed>  $parameters  What the action does, as it will run: bound into the approval
     * @param  Closure(): TResult  $work
     * @return TResult
     *
     * @throws ApprovalException
     */
    public function run(string $action, Authenticatable $holder, array $parameters, Closure $work, ?ApprovalAnswer $answer = null, ?Authenticatable $actor = null): mixed
    {
        return $this->gate->run($action, $holder, $parameters, $work, $answer, $actor);
    }
}
