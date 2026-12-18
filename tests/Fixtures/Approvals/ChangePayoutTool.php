<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Tests\Fixtures\Approvals;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Concerns\RequiresApproval;

/**
 * A host's tool whose action needs the holder's approval, for tests of
 * `RequiresApproval`. `$changes` counts the changes it made.
 */
#[Description('Change where the signed-in user\'s payouts go. Needs their approval.')]
final class ChangePayoutTool extends Tool
{
    use RequiresApproval;

    public static int $changes = 0;

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user instanceof Authenticatable) {
            return Response::error('Unauthorized.');
        }

        $parameters = ['account' => (string) $request->get('account'), 'amount' => (string) $request->get('amount')];

        return $this->withApproval(
            'payouts.account.change',
            $user,
            $parameters,
            function (): string {
                self::$changes++;

                return 'changed';
            },
            fn (mixed $result): ResponseFactory => Response::structured(['result' => $result]),
            $request->all(),
        );
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'account' => $schema->string()->required(),
            'amount' => $schema->string()->required(),
        ] + $this->approvalSchema($schema);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ['result' => $schema->string()->required()];
    }
}
