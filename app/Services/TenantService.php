<?php

namespace App\Services;

use App\Models\Client;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class TenantService
{
    /**
     * Client code ke basis par 'tenant' DB connection ko
     * runtime par configure aur reconnect karta hai.
     */
    public static function configure(string $clientCode): Client
    {
        $client = Client::where('client_code', strtoupper($clientCode))->first();

        if (! $client) {
            throw new \RuntimeException('Invalid client code: ' . $clientCode);
        }

        Config::set('database.connections.tenant.host', $client->db_server);
        Config::set('database.connections.tenant.port', $client->db_port);
        Config::set('database.connections.tenant.database', $client->db_name);
        Config::set('database.connections.tenant.username', $client->db_user);
        Config::set('database.connections.tenant.password', $client->db_password);

        // This is used for disconnect old cached connection
        DB::purge('tenant');
        // This is used for connect agaian new DB
        DB::reconnect('tenant');

        return $client;
    }
}