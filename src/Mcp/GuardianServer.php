<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Mcp;

use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\ToolSearch;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\ApproveApprovalTool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\CancelApprovalTool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\CreateApprovalPolicyTool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\DeleteApprovalPolicyTool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\DenyApprovalTool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\ListApprovalOptOutsTool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\ListApprovalPoliciesTool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\ListApprovalsTool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\ListMyApprovalsTool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\ListVerifiedDestinationsTool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\RemoveVerifiedDestinationTool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\RevokeApprovalOptOutTool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\SendApprovalChallengeTool;
use RefactorCircus\Guardian\Domains\Approval\Mcp\Tools\ShowApprovalTool;
use RefactorCircus\Guardian\Domains\LoginProtection\Mcp\Tools\ClearLockoutTool;
use RefactorCircus\Guardian\Domains\LoginProtection\Mcp\Tools\CreateIpRuleTool;
use RefactorCircus\Guardian\Domains\LoginProtection\Mcp\Tools\DeleteIpRuleTool;
use RefactorCircus\Guardian\Domains\LoginProtection\Mcp\Tools\ListIpRulesTool;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools\AdoptOAuthClientTool;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools\ListOAuthClientsTool;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools\ListOAuthGrantsTool;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools\ListUserOAuthGrantsTool;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools\RevokeOAuthClientTool;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools\RevokeOAuthGrantTool;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools\RevokeUserOAuthGrantsTool;
use RefactorCircus\Guardian\Domains\OAuth\Mcp\Tools\UpdateOAuthClientTool;
use RefactorCircus\Guardian\Domains\Password\Mcp\Tools\ShowPasswordPolicyTool;
use RefactorCircus\Guardian\Domains\Permission\Mcp\Tools\CreatePermissionTool;
use RefactorCircus\Guardian\Domains\Permission\Mcp\Tools\DeletePermissionTool;
use RefactorCircus\Guardian\Domains\Permission\Mcp\Tools\ListPermissionsTool;
use RefactorCircus\Guardian\Domains\Permission\Mcp\Tools\UpdatePermissionTool;
use RefactorCircus\Guardian\Domains\Role\Mcp\Tools\AssignRoleTool;
use RefactorCircus\Guardian\Domains\Role\Mcp\Tools\CreateRoleTool;
use RefactorCircus\Guardian\Domains\Role\Mcp\Tools\DeleteRoleTool;
use RefactorCircus\Guardian\Domains\Role\Mcp\Tools\ListRoleAssignmentsTool;
use RefactorCircus\Guardian\Domains\Role\Mcp\Tools\ListRolesTool;
use RefactorCircus\Guardian\Domains\Role\Mcp\Tools\ListUserAbilitiesTool;
use RefactorCircus\Guardian\Domains\Role\Mcp\Tools\RevokeRoleTool;
use RefactorCircus\Guardian\Domains\Role\Mcp\Tools\ShowRoleTool;
use RefactorCircus\Guardian\Domains\Role\Mcp\Tools\UpdateRoleTool;
use RefactorCircus\Guardian\Domains\Scim\Mcp\Tools\CreateScimTokenTool;
use RefactorCircus\Guardian\Domains\Scim\Mcp\Tools\ListScimTokensTool;
use RefactorCircus\Guardian\Domains\Scim\Mcp\Tools\RevokeScimTokenTool;
use RefactorCircus\Guardian\Domains\SecurityEvent\Mcp\Tools\ListMySecurityEventsTool;
use RefactorCircus\Guardian\Domains\SecurityEvent\Mcp\Tools\ListSecurityEventsTool;
use RefactorCircus\Guardian\Domains\SecurityEvent\Mcp\Tools\ShowSecurityEventTool;
use RefactorCircus\Guardian\Domains\Session\Mcp\Tools\ForgetDeviceTool;
use RefactorCircus\Guardian\Domains\Session\Mcp\Tools\ListDevicesTool;
use RefactorCircus\Guardian\Domains\Session\Mcp\Tools\ListSessionsTool;
use RefactorCircus\Guardian\Domains\Session\Mcp\Tools\ListUserSessionsTool;
use RefactorCircus\Guardian\Domains\Session\Mcp\Tools\RevokeOtherSessionsTool;
use RefactorCircus\Guardian\Domains\Session\Mcp\Tools\RevokeSessionTool;
use RefactorCircus\Guardian\Domains\Session\Mcp\Tools\RevokeUserSessionsTool;
use RefactorCircus\Guardian\Domains\Sso\Mcp\Tools\CreateSsoConnectionTool;
use RefactorCircus\Guardian\Domains\Sso\Mcp\Tools\DeleteSsoConnectionTool;
use RefactorCircus\Guardian\Domains\Sso\Mcp\Tools\ListSsoConnectionsTool;
use RefactorCircus\Guardian\Domains\Sso\Mcp\Tools\ListSsoIdentitiesTool;
use RefactorCircus\Guardian\Domains\Sso\Mcp\Tools\ShowSsoConnectionTool;
use RefactorCircus\Guardian\Domains\Sso\Mcp\Tools\UnlinkSsoIdentityTool;
use RefactorCircus\Guardian\Domains\Sso\Mcp\Tools\UpdateSsoConnectionTool;
use RefactorCircus\Guardian\Domains\Token\Mcp\Tools\ListTokensTool;
use RefactorCircus\Guardian\Domains\Token\Mcp\Tools\ListUserTokensTool;
use RefactorCircus\Guardian\Domains\Token\Mcp\Tools\RevokeTokenTool;
use RefactorCircus\Guardian\Domains\Token\Mcp\Tools\RevokeUserTokensTool;
use RefactorCircus\Guardian\Domains\TwoFactor\Mcp\Tools\CreateTwoFactorPolicyTool;
use RefactorCircus\Guardian\Domains\TwoFactor\Mcp\Tools\DeleteTwoFactorPolicyTool;
use RefactorCircus\Guardian\Domains\TwoFactor\Mcp\Tools\ListPasskeysTool;
use RefactorCircus\Guardian\Domains\TwoFactor\Mcp\Tools\ListTwoFactorPoliciesTool;
use RefactorCircus\Guardian\Domains\TwoFactor\Mcp\Tools\RemovePasskeyTool;
use RefactorCircus\Guardian\Domains\TwoFactor\Mcp\Tools\RemoveTwoFactorMethodTool;
use RefactorCircus\Guardian\Domains\TwoFactor\Mcp\Tools\ResetTwoFactorTool;
use RefactorCircus\Guardian\Domains\TwoFactor\Mcp\Tools\ShowTwoFactorTool;
use RefactorCircus\Guardian\Domains\TwoFactor\Mcp\Tools\UpdateTwoFactorPolicyTool;
use RefactorCircus\Guardian\Support\Integration;
use RefactorCircus\Keen\Facades\Keen;
use RefactorCircus\Keystone\Mcp\Server;

#[Name('Guardian')]
#[Version('1.0.0')]
#[Instructions(
    'Manage roles, permissions and who holds them, read the security log, see and reset two-factor and set who must use it, see and revoke sessions and devices, read the password rules, list and revoke API tokens, clear sign-in lockouts and manage IP rules, see and answer action approvals and set which actions need them, and manage the single sign-on connections, linked sign-in identities '.
    'and SCIM provisioning tokens of Roster organizations, and OAuth clients and connected apps. Every call acts as the signed-in user and needs the '.
    'matching guardian.* permission (guardian.roles.view, guardian.roles.manage, guardian.roles.assign, '.
    'guardian.security.view, guardian.security.manage, guardian.two-factor.manage, guardian.sessions.manage, guardian.tokens.manage, guardian.approvals.view, guardian.approval-policies.manage, guardian.sso.view, guardian.sso.manage, guardian.scim.manage, guardian.oauth.manage) in the scope it is '.
    'about; everyone may read their own security events and two-factor status and manage their own sessions, devices, API tokens, connected apps, approvals, opt-outs and destinations. An action that needs approval answers approval_required with what is being approved and where the code went: show it to the account holder, ask them for the code (never guess or reuse one), and call the same tool again with the same arguments plus approval_id and approval_code.',
)]
final class GuardianServer extends Server
{
    /**
     * Every tool the server offers. The SSO and SCIM tools keep the names,
     * descriptions and output schemas they had in Roster.
     *
     * @var array<int, class-string<Tool>>
     */
    public const array TOOLS = [
        // Roles
        ListRolesTool::class,
        ShowRoleTool::class,
        CreateRoleTool::class,
        UpdateRoleTool::class,
        DeleteRoleTool::class,
        ListRoleAssignmentsTool::class,
        AssignRoleTool::class,
        RevokeRoleTool::class,
        ListUserAbilitiesTool::class,
        // Permissions
        ListPermissionsTool::class,
        CreatePermissionTool::class,
        UpdatePermissionTool::class,
        DeletePermissionTool::class,
        // Security log
        ListSecurityEventsTool::class,
        ShowSecurityEventTool::class,
        ListMySecurityEventsTool::class,
        // Two-factor
        ShowTwoFactorTool::class,
        RemoveTwoFactorMethodTool::class,
        ListPasskeysTool::class,
        RemovePasskeyTool::class,
        ResetTwoFactorTool::class,
        ListTwoFactorPoliciesTool::class,
        CreateTwoFactorPolicyTool::class,
        UpdateTwoFactorPolicyTool::class,
        DeleteTwoFactorPolicyTool::class,
        // Sessions and devices
        ListSessionsTool::class,
        RevokeSessionTool::class,
        RevokeOtherSessionsTool::class,
        ListUserSessionsTool::class,
        RevokeUserSessionsTool::class,
        ListDevicesTool::class,
        ForgetDeviceTool::class,
        // Passwords
        ShowPasswordPolicyTool::class,
        // API tokens (listed and revoked; never issued over MCP)
        ListTokensTool::class,
        RevokeTokenTool::class,
        ListUserTokensTool::class,
        RevokeUserTokensTool::class,
        // Login protection
        ClearLockoutTool::class,
        ListIpRulesTool::class,
        CreateIpRuleTool::class,
        DeleteIpRuleTool::class,
        // Single sign-on
        ListSsoConnectionsTool::class,
        ShowSsoConnectionTool::class,
        CreateSsoConnectionTool::class,
        UpdateSsoConnectionTool::class,
        DeleteSsoConnectionTool::class,
        ListSsoIdentitiesTool::class,
        UnlinkSsoIdentityTool::class,
        // SCIM provisioning
        ListScimTokensTool::class,
        CreateScimTokenTool::class,
        RevokeScimTokenTool::class,
        // Action approvals
        ListApprovalsTool::class,
        ShowApprovalTool::class,
        ListMyApprovalsTool::class,
        ApproveApprovalTool::class,
        DenyApprovalTool::class,
        SendApprovalChallengeTool::class,
        CancelApprovalTool::class,
        ListApprovalPoliciesTool::class,
        CreateApprovalPolicyTool::class,
        DeleteApprovalPolicyTool::class,
        ListApprovalOptOutsTool::class,
        RevokeApprovalOptOutTool::class,
        ListVerifiedDestinationsTool::class,
        RemoveVerifiedDestinationTool::class,
        // OAuth connected apps and clients (clients are created over HTTP only)
        ListOAuthGrantsTool::class,
        RevokeOAuthGrantTool::class,
        ListUserOAuthGrantsTool::class,
        RevokeUserOAuthGrantsTool::class,
        ListOAuthClientsTool::class,
        UpdateOAuthClientTool::class,
        AdoptOAuthClientTool::class,
        RevokeOAuthClientTool::class,
    ];

    /**
     * Behind ToolSearch, as Keystone's servers and Roster's offered them.
     *
     * @var array<class-string<ToolSearch>, array<int, class-string<Tool>|Tool>>|array<int, class-string<Tool>|Tool>
     */
    protected array $tools = [
        ToolSearch::class => self::TOOLS,
    ];

    /**
     * The SSO and SCIM tools work on Roster's organizations and users, so
     * without a Roster they can work with the server leaves them out; every
     * other tool is offered (criterion 3). Keen 4 adds Guardian's history
     * tool, `list-guardian-history-tool`, only while
     * `guardian.keen.history.mcp` is true and Guardian audits. Built from
     * `TOOLS` each time, so a second context adds it once.
     */
    public function createContext(): ServerContext
    {
        $tools = app(Integration::class)->rosterInstalled()
            ? self::TOOLS
            : array_values(array_filter(
                self::TOOLS,
                fn (string $tool): bool => ! str_starts_with($tool, 'RefactorCircus\\Guardian\\Domains\\Sso\\')
                    && ! str_starts_with($tool, 'RefactorCircus\\Guardian\\Domains\\Scim\\'),
            ));

        $this->tools = [ToolSearch::class => [...$tools, ...Keen::historyTools('guardian')]];

        return parent::createContext();
    }
}
