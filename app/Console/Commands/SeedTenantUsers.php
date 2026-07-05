<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\User;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SeedTenantUsers extends Command
{
    protected $signature = 'tenants:seed-users';
    protected $description = 'Seed one sample user into each tenant database';

    public function handle(): int
    {
        $users = [
            'IBM'  => ['name' => 'IBM User',  'email' => 'ibmuser@gmail.com',  'password' => 'password'],
            'HCL'  => ['name' => 'HCL User',  'email' => 'hcluser@gmail.com',  'password' => 'password'],
            'INFY' => ['name' => 'Infosys User', 'email' => 'infyuser@gmail.com', 'password' => 'password'],
        ];

        foreach ($users as $clientCode => $data) {
            $client = Client::where('client_code', $clientCode)->first();

            if (! $client) {
                $this->error("Client {$clientCode} not found, skipping.");
                continue;
            }

            TenantService::configure($clientCode);

            User::on('tenant')->updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make($data['password']),
                ]
            );

            $this->info("Seeded {$data['email']} into {$client->db_name}");
        }

        return self::SUCCESS;
    }
}