<?php

declare(strict_types=1);

use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\ApproveApprovalTool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\CreateApprovalPolicyTool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\ListMyApprovalsTool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\ShowApprovalTool;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalModel;
use RefactorCircus\Guardian\Domains\Approval\Models\ApprovalPolicyModel;
use RefactorCircus\Guardian\Tests\Fixtures\Approvals\ApprovalFixtureServer;
use RefactorCircus\Guardian\Tests\Fixtures\Approvals\ChangePayoutTool;
use RefactorCircus\Keystone\Testing\McpTools;

require_once __DIR__.'/../Approval/helpers.php';

// Criteria 24 and 26: approvals over MCP, and a host tool behind approval.

beforeEach(function (): void {
    $this->channel = fakeOneTimeCodeChannel();
    $this->holder = signedIn(user(['email' => 'ada@example.com', 'email_verified_at' => now()]));
    definePayoutChange();
    ChangePayoutTool::$changes = 0;
});

it('answers approval_required with what is approved, then runs on the same call plus the code', function (): void {
    $arguments = ['account' => 'GB33BUKB20201555555555', 'amount' => '250.00'];

    $first = McpTools::call(ApprovalFixtureServer::class, ChangePayoutTool::class, $arguments);
    $first->assertHasErrors()->assertStructuredContent(fn ($json) => $json
        ->where('code', 'approval_required')
        ->where('approval.destination', 'a***@example.com')
        ->where('approval.summary.Account', '••••5555')
        ->etc());

    $id = ApprovalModel::query()->sole()->id;

    McpTools::call(ApprovalFixtureServer::class, ChangePayoutTool::class, $arguments + ['approval_id' => $id, 'approval_code' => $this->channel->lastCode()])
        ->assertHasNoErrors()
        ->assertStructuredContent(['result' => 'changed']);

    expect(ChangePayoutTool::$changes)->toBe(1);
});

it('refuses the code when the arguments changed, and runs nothing', function (): void {
    McpTools::call(ApprovalFixtureServer::class, ChangePayoutTool::class, ['account' => 'GB33BUKB20201555555555', 'amount' => '250.00']);
    $id = ApprovalModel::query()->sole()->id;

    McpTools::call(ApprovalFixtureServer::class, ChangePayoutTool::class, ['account' => 'GB33BUKB20201599999999', 'amount' => '250.00', 'approval_id' => $id, 'approval_code' => $this->channel->lastCode()])
        ->assertHasErrors()->assertStructuredContent(fn ($json) => $json->where('code', 'approval_invalid')->etc());

    expect(ChangePayoutTool::$changes)->toBe(0);
});

it('lists, shows and approves the holder\'s own approvals as tools', function (): void {
    $asked = payoutChange($this->holder);

    mcpTool(ListMyApprovalsTool::class, ['status' => 'pending'])->assertHasNoErrors()->assertSee($asked->approval['id']);
    mcpTool(ShowApprovalTool::class, ['approval' => $asked->approval['id']])->assertHasNoErrors()->assertSee('requested');
    mcpTool(ApproveApprovalTool::class, ['approval' => $asked->approval['id'], 'code' => '000000'])->assertHasErrors();
    mcpTool(ApproveApprovalTool::class, ['approval' => $asked->approval['id'], 'code' => $this->channel->lastCode()])->assertHasNoErrors()->assertSee('approved');

    expect(payoutChange($this->holder, ['approval_id' => $asked->approval['id']]))->toBe('changed');
});

it('creates an approval policy as a tool', function (): void {
    mcpTool(CreateApprovalPolicyTool::class, ['action' => 'payouts.account.change', 'mode' => 'off'])->assertHasNoErrors();

    expect(ApprovalPolicyModel::query()->sole()->mode->value)->toBe('off');
});
