<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RefactorCircus\Guardian\Exceptions\RollbackRefusedException;
use RefactorCircus\Guardian\Support\Tables;

/**
 * Guardian's action approvals (transaction authorization): the approvals
 * bound to an action's content, their append-only trail, their codes (only
 * as HMACs), the policies that decide who is gated, the holders' opt-out
 * consents, and the destinations users proved they control (D-010). Needs
 * nothing from Roster. A table already in place is left alone; down() drops
 * nothing while one holds rows, unless `guardian.migrations.force_rollback`
 * is on.
 */
return new class extends Migration
{
    public function up(): void
    {
        $approvals = Tables::name('approvals');

        if (! Schema::hasTable($approvals)) {
            Schema::create($approvals, function (Blueprint $table) use ($approvals): void {
                $table->ulid('id')->primary();
                $table->string('action', 64);
                $table->string('holder_id', 64);
                $table->string('actor_id', 64)->nullable();
                $table->string('status', 16);
                $table->char('binding', 64);
                $table->string('title');
                $table->json('summary');
                $table->string('method', 32)->nullable();
                $table->text('destination')->nullable();
                $table->string('destination_masked')->nullable();
                $table->char('destination_hash', 64)->nullable();
                $table->timestamp('expires_at');
                $table->unsignedInteger('attempts')->default(0);
                $table->unsignedInteger('max_attempts')->default(5);
                $table->unsignedInteger('sends')->default(0);
                $table->timestamp('last_sent_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->string('approved_method', 32)->nullable();
                $table->timestamp('consumed_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->string('end_reason', 32)->nullable();
                $table->string('consent_id', 26)->nullable();
                $table->timestamps();

                $table->index(['holder_id', 'status'], $approvals.'_holder_status_index');
                $table->index(['action', 'status'], $approvals.'_action_status_index');
                $table->index('created_at', $approvals.'_created_at_index');
            });
        }

        $events = Tables::name('approval_events');

        if (! Schema::hasTable($events)) {
            Schema::create($events, function (Blueprint $table) use ($events, $approvals): void {
                $table->ulid('id')->primary();
                $table->foreignUlid('approval_id')->constrained($approvals)->cascadeOnDelete();
                $table->string('type', 32);
                $table->string('method', 32)->nullable();
                $table->string('actor_id', 64)->nullable();
                $table->json('context')->nullable();
                $table->timestamp('created_at');

                $table->index(['approval_id', 'created_at'], $events.'_approval_index');
            });
        }

        $codes = Tables::name('approval_codes');

        if (! Schema::hasTable($codes)) {
            Schema::create($codes, function (Blueprint $table) use ($approvals): void {
                $table->ulid('id')->primary();
                $table->foreignUlid('approval_id')->unique()->constrained($approvals)->cascadeOnDelete();
                $table->char('code_hash', 64);
                $table->timestamp('expires_at');
                $table->timestamp('created_at');
            });
        }

        $policies = Tables::name('approval_policies');

        if (! Schema::hasTable($policies)) {
            Schema::create($policies, function (Blueprint $table) use ($policies): void {
                $table->ulid('id')->primary();
                $table->string('action', 64)->default('*');
                $table->string('scope_type')->nullable();
                $table->string('scope_id', 64)->nullable();
                $table->string('role')->nullable();
                $table->string('mode', 16);
                $table->string('min_method', 32)->nullable();
                $table->timestamps();

                $table->index('action', $policies.'_action_index');
            });
        }

        $consents = Tables::name('approval_consents');

        if (! Schema::hasTable($consents)) {
            Schema::create($consents, function (Blueprint $table) use ($consents): void {
                $table->ulid('id')->primary();
                $table->string('user_id', 64);
                $table->string('action', 64);
                $table->string('notice_version', 32);
                $table->string('source', 16);
                $table->string('actor_id', 64)->nullable();
                $table->timestamp('accepted_at');
                $table->timestamp('revoked_at')->nullable();
                $table->string('revoked_by', 64)->nullable();
                $table->timestamps();

                $table->index(['user_id', 'action'], $consents.'_user_action_index');
            });
        }

        $destinations = Tables::name('verified_destinations');

        if (! Schema::hasTable($destinations)) {
            Schema::create($destinations, function (Blueprint $table) use ($destinations): void {
                $table->ulid('id')->primary();
                $table->string('user_id', 64);
                $table->string('type', 8);
                $table->text('destination');
                $table->string('destination_masked');
                $table->char('destination_hash', 64);
                $table->char('code_hash', 64)->nullable();
                $table->timestamp('code_expires_at')->nullable();
                $table->unsignedInteger('attempts')->default(0);
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'type', 'destination_hash'], $destinations.'_user_destination_unique');
            });
        }
    }

    public function down(): void
    {
        $tables = array_map(fn (string $key): string => Tables::name($key), ['verified_destinations', 'approval_consents', 'approval_policies', 'approval_codes', 'approval_events', 'approvals']);

        $holding = array_values(array_filter($tables, fn (string $table): bool => Schema::hasTable($table) && DB::table($table)->exists()));

        if (Config::get('guardian.migrations.force_rollback') !== true && $holding !== []) {
            throw RollbackRefusedException::forTables($holding);
        }

        foreach ($tables as $table) {
            Schema::dropIfExists($table);
        }
    }
};
