<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class MigrateTenants extends Command
{
    protected $signature = 'tenants:migrate';
    protected $description = 'Create users + personal_access_tokens tables in every tenant database';

    public function handle(): int
    {
        $clients = Client::all();

        if ($clients->isEmpty()) {
            $this->error('Clients not founds');
            return self::FAILURE;
        }

        foreach ($clients as $client) {
            $this->info("Migrating tenant: {$client->client_code} ({$client->db_name})");

            TenantService::configure($client->client_code);

            if (! Schema::connection('tenant')->hasTable('users')) {
                Schema::connection('tenant')->create('users', function (Blueprint $table) {
                    $table->id();
                    $table->string('name');
                    $table->string('email')->unique();
                    $table->timestamp('email_verified_at')->nullable();
                    $table->string('password');
                    $table->rememberToken();
                    $table->timestamps();
                });
                $this->line('  -> users table created');
            } else {
                $this->line('  -> users table already exists');
            }

            if (! Schema::connection('tenant')->hasTable('personal_access_tokens')) {
                Schema::connection('tenant')->create('personal_access_tokens', function (Blueprint $table) {
                    $table->id();
                    $table->morphs('tokenable');
                    $table->string('name');
                    $table->string('token', 64)->unique();
                    $table->text('abilities')->nullable();
                    $table->timestamp('last_used_at')->nullable();
                    $table->timestamp('expires_at')->nullable();
                    $table->timestamps();
                });
                $this->line('  -> personal_access_tokens table created');
            } else {
                $this->line('  -> personal_access_tokens table already exists');
            }
        }

        $this->info('All Tenant Migration Successfully.');
        return self::SUCCESS;
    }
}