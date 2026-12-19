<?php
// Dahiinn P1.S1 ID-0079 LOCKED R1

namespace Database\Seeders;

use App\Services\ReferenceSeeder;
use Illuminate\Database\Seeder;

/** `php artisan db:seed` loads the reference data only. The demo data and the owners come from Dahiinn:install. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(ReferenceSeeder::class)->run();
    }
}
