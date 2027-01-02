<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Guardian\Domains\OAuth\Data\RecordOAuthGrantData;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthGrantRecordedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthGrantRecordingActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Events\OAuthGrantRecordingFailedActionEvent;
use RefactorCircus\Guardian\Domains\OAuth\Models\OAuthGrantModel;
use RefactorCircus\Guardian\Domains\OAuth\Services\OAuthLog;
use RefactorCircus\Guardian\Domains\SecurityEvent\Enums\SecurityEventType;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class RecordOAuthGrantAction extends Action
{
    public function __construct(private readonly OAuthLog $log) {}

    /**
     * Record a user's approval of a client: the grant is made, or its
     * scopes and resources grow and it is live again. Recorded as
     * `oauth.grant_approved`. Only the authorization flow calls this.
     */
    protected function handle(RecordOAuthGrantData $data): OAuthGrantModel
    {
        OAuthGrantRecordingActionEvent::dispatch($data);

        try {
            $grant = DB::transaction(function () use ($data): OAuthGrantModel {
                $grant = OAuthGrantModel::query()->where('user_id', $data->user)->where('client_id', $data->client)->lockForUpdate()->first();
                $now = now();

                if ($grant === null) {
                    $grant = OAuthGrantModel::query()->create([
                        'user_id' => $data->user,
                        'client_id' => $data->client,
                        'scopes' => array_values(array_unique($data->scopes)),
                        'resources' => array_values(array_unique($data->resources)),
                        'first_approved_at' => $now,
                        'last_approved_at' => $now,
                    ]);
                } else {
                    $live = $grant->revoked_at === null;

                    $grant->forceFill([
                        'scopes' => array_values(array_unique([...($live ? $grant->scopes : []), ...$data->scopes])),
                        'resources' => array_values(array_unique([...($live ? $grant->resources : []), ...$data->resources])),
                        'last_approved_at' => $now,
                        'revoked_at' => null,
                    ])->save();
                }

                $this->log->record(SecurityEventType::OAuthGrantApproved, $data->user, ['client' => $data->client, 'scopes' => implode(' ', $data->scopes)]);

                return $grant;
            });
        } catch (Throwable $exception) {
            OAuthGrantRecordingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        OAuthGrantRecordedActionEvent::dispatch($grant);

        return $grant;
    }
}
