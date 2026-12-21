<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\Approval\Mcp\Concerns;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Guardian\Domains\Approval\Approvals;
use RefactorCircus\Guardian\Domains\Approval\Data\ApprovalAnswer;
use RefactorCircus\Guardian\Domains\Approval\Exceptions\ApprovalException;

/**
 * For a host's MCP tool whose action needs approval (criterion 26): add
 * `approvalSchema()` to the tool's schema and run the work through
 * `withApproval()`. Until the holder approves, the tool answers an error
 * whose structured content is the problem document (`code`, `approval`
 * with its id, masked destination, title and summary), so the agent can
 * show what is being approved, ask the holder for the code, and call the
 * same tool again with the same arguments plus `approval_id` and
 * `approval_code`.
 */
trait RequiresApproval
{
    /**
     * The arguments that answer an approval.
     *
     * @return array<string, Type>
     */
    protected function approvalSchema(JsonSchema $schema): array
    {
        return [
            'approval_id' => $schema->string()->description('The approval this call answers, from the previous call\'s approval.id.'),
            'approval_code' => $schema->string()->description('The code the account holder received. Never guess or reuse one.'),
            'approval_method' => $schema->string()->description('Ask for the code by another method the holder can use (email, sms, totp).'),
            'resend' => $schema->boolean()->description('Send the code again.'),
        ];
    }

    /**
     * Run the work once the holder approved exactly this action.
     *
     * @param  array<string, mixed>  $parameters  What the action does, as it will run
     * @param  Closure(): mixed  $work
     * @param  array<string, mixed>  $arguments  The tool call's arguments (the approval_* ones are read)
     * @param  Closure(mixed): (Response|ResponseFactory)  $respond  Turns the work's result into the tool's answer
     */
    protected function withApproval(string $action, Authenticatable $holder, array $parameters, Closure $work, Closure $respond, array $arguments, ?Authenticatable $actor = null): Response|ResponseFactory
    {
        try {
            return $respond(app(Approvals::class)->run($action, $holder, $parameters, $work, ApprovalAnswer::fromArray($arguments), $actor ?? $holder));
        } catch (ApprovalException $exception) {
            return Response::make(Response::error($exception->getMessage()))->withStructuredContent($exception->toArray());
        }
    }
}
