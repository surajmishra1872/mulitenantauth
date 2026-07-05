<?php

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    public function run(): void
    {
        $clients = [
            [
                'client_code'  => 'IBM',
                'db_server'    => '127.0.0.1',
                'db_port'      => '3306',
                'db_name'      => 'ibm_db',
                'db_user'      => 'root',
                'db_password'  => '',
            ],
            [
                'client_code'  => 'HCL',
                'db_server'    => '127.0.0.1',
                'db_port'      => '3306',
                'db_name'      => 'hcl_db',
                'db_user'      => 'root',
                'db_password'  => '',
            ],
            [
                'client_code'  => 'INFY',
                'db_server'    => '127.0.0.1',
                'db_port'      => '3306',
                'db_name'      => 'infosys_db',
                'db_user'      => 'root',
                'db_password'  => '',
            ],
        ];

        foreach ($clients as $client) {
            Client::updateOrCreate(['client_code' => $client['client_code']], $client);
        }
    }
}