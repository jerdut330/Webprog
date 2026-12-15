<?php

namespace Database\Seeders;

use App\Models\Faculty;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CatalogSeeder::class);

        foreach (['School of Design', 'Faculty of Engineering', 'School of Computer Science'] as $name) {
            Faculty::firstOrCreate(['name' => $name]);
        }

        if (app()->environment('local', 'testing') || config('offcut.demo_data')) {
            $this->call(DemoSeeder::class);
        }
    }
}
