<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Tests\Fixtures\Approvals;

use Laravel\Mcp\Server;

/**
 * A host's MCP server with one approval-protected tool.
 */
final class ApprovalFixtureServer extends Server
{
    protected array $tools = [ChangePayoutTool::class];
}
