<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\Passport;

return new class extends Migration {
    public function up(): void
    {
        $legacyColumns = [
            'user_id',
            'redirect',
            'personal_access_client',
            'password_client',
        ];

        $newColumns = [
            'owner_id',
            'owner_type',
            'redirect_uris',
            'grant_types',
        ];

        foreach ($legacyColumns as $column) {
            if (! Schema::hasColumn('oauth_clients', $column)) {
                throw new RuntimeException(
                    "Missing expected oauth_clients column: {$column}"
                );
            }
        }

        foreach ($newColumns as $column) {
            if (Schema::hasColumn('oauth_clients', $column)) {
                throw new RuntimeException(
                    "Unexpected existing oauth_clients column: {$column}"
                );
            }
        }

        Schema::table('oauth_clients', function (Blueprint $table) {
            $table->nullableMorphs('owner', after: 'user_id');

            $table->after('provider', function (Blueprint $table) {
                $table->text('redirect_uris')->nullable();
                $table->text('grant_types')->nullable();
            });

            $table->string('secret', 100)->nullable()->change();
        });

        foreach (Passport::client()->cursor() as $client) {
            $provider = $client->provider
                ?: config('auth.guards.api.provider');

            Model::withoutTimestamps(
                fn () => $client->forceFill([
                    'owner_id' => $client->user_id,

                    'owner_type' => $client->user_id
                        ? config("auth.providers.{$provider}.model")
                        : null,

                    'redirect_uris' => $client->redirect_uris,

                    'grant_types' => $client->grant_types,
                ])->save()
            );
        }

        Schema::table('oauth_clients', function (Blueprint $table) {
            $table->dropColumn([
                'user_id',
                'redirect',
                'personal_access_client',
                'password_client',
            ]);

            $table->text('redirect_uris')->nullable(false)->change();
            $table->text('grant_types')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        throw new LogicException(
            'Restore the pre-upgrade backup to revert Passport 13.'
        );
    }

    public function getConnection(): ?string
    {
        return $this->connection ?? config('passport.connection');
    }
};
