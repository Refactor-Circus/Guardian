<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RefactorCircus\Guardian\Exceptions\RollbackRefusedException;
use RefactorCircus\Guardian\Support\Tables;
use RefactorCircus\Guardian\Support\UserKey;

/**
 * Guardian's OAuth layer over Passport: each client's policy (the scopes it
 * may be granted, never null, and how it was registered), each user's grant
 * to a client (the consent record behind "connected apps"), and the
 * resource indicators (RFC 8707) bound to each authorization code and
 * access token. Passport's own tables are left as Passport made them. A
 * table already in place is left alone; down() drops nothing while any
 * holds rows, unless `guardian.migrations.force_rollback` is on.
 */
return new class extends Migration
{
    public function up(): void
    {
        $clients = Tables::name('oauth_clients');
        $grants = Tables::name('oauth_grants');
        $resources = Tables::name('oauth_token_resources');

        if (! Schema::hasTable($clients)) {
            Schema::create($clients, function (Blueprint $table) use ($clients): void {
                $table->ulid('id')->primary();
                $table->string('client_id', 100);
                $table->json('scopes');
                $table->string('registration_method', 32);
                $table->boolean('can_introspect')->default(false);
                $table->string('client_uri', 2048)->nullable();
                $table->string('logo_uri', 2048)->nullable();
                $table->string('metadata_document_url', 2048)->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();

                $table->unique('client_id', $clients.'_client_unique');
            });
        }

        if (! Schema::hasTable($grants)) {
            Schema::create($grants, function (Blueprint $table) use ($grants): void {
                $table->ulid('id')->primary();
                UserKey::column($table, 'user_id');
                $table->string('client_id', 100);
                $table->json('scopes');
                $table->json('resources');
                $table->timestamp('first_approved_at');
                $table->timestamp('last_approved_at');
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'client_id'], $grants.'_user_client_unique');
                $table->index('client_id', $grants.'_client_index');
            });
        }

        if (! Schema::hasTable($resources)) {
            Schema::create($resources, function (Blueprint $table) use ($resources): void {
                $table->id();
                $table->string('token_type', 16);
                $table->string('token_id', 100);
                $table->json('resources');
                $table->timestamp('expires_at')->nullable();

                $table->unique(['token_type', 'token_id'], $resources.'_token_unique');
                $table->index('expires_at', $resources.'_expires_index');
            });
        }
    }

    public function down(): void
    {
        $tables = [Tables::name('oauth_token_resources'), Tables::name('oauth_grants'), Tables::name('oauth_clients')];

        $holding = array_values(array_filter($tables, fn (string $table): bool => Schema::hasTable($table) && DB::table($table)->exists()));

        if (Config::get('guardian.migrations.force_rollback') !== true && $holding !== []) {
            throw RollbackRefusedException::forTables($holding);
        }

        foreach ($tables as $table) {
            Schema::dropIfExists($table);
        }
    }
};
