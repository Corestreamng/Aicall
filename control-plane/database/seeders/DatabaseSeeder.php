<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Production-safe seed: roles, organisation, first administrator and default settings only.
     * Demo data lives in DemoDataSeeder and is used by the automated test suite only.
     */
    public function run(): void
    {
        $this->call(ProductionSeeder::class);
    }
}
