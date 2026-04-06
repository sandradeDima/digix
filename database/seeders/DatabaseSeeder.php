<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->ensurePassportPersonalAccessClient();

        $this->call(UserSeeder::class);
        $this->call(CartasSeeder::class);
        $this->call(SillaSeeder::class);
        $this->call(MotivoRetiroSeeder::class);
        $this->call(MonedasPredefinidasSeeder::class);
        $this->call(ConfiguracionSeeder::class);
    }

    private function ensurePassportPersonalAccessClient(): void
    {
        if (!Schema::hasTable('oauth_clients') || !Schema::hasTable('oauth_personal_access_clients')) {
            return;
        }

        $hasPersonalAccessClient = DB::table('oauth_personal_access_clients')
            ->join('oauth_clients', 'oauth_clients.id', '=', 'oauth_personal_access_clients.client_id')
            ->where('oauth_clients.revoked', false)
            ->exists();

        if ($hasPersonalAccessClient) {
            return;
        }

        Artisan::call('passport:client', [
            '--personal' => true,
            '--name' => 'Digix Personal Access Client',
            '--no-interaction' => true,
        ]);
    }
}
