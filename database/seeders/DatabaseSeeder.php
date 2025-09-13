<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

// Individual seeders
use Database\Seeders\UserSeeder;
use Database\Seeders\BuildingStructureSeeder;
use Database\Seeders\ConversationMessagingSeeder;
use Database\Seeders\RescueRequestSeeder;
use Database\Seeders\AuditTrailSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            BuildingStructureSeeder::class,
            ConversationMessagingSeeder::class,
            RescueRequestSeeder::class,
            AuditTrailSeeder::class,
        ]);
    }
}
