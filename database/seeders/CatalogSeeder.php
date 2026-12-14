<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        // Approximate densities in kg/m³, used when estimating the whole bundle.
        $catalog = [
            'Wood' => ['MDF' => 750, 'Plywood' => 600, 'Balsa wood' => 160],
            'Plastic' => ['Acrylic' => 1180, 'PVC sheet' => 1400],
            'Paper' => ['Cardboard' => 690],
            'Foam' => ['Foam board' => 100],
            'Textile' => ['Fabric' => 300],
        ];

        foreach ($catalog as $name => $materials) {
            $category = Category::firstOrCreate(['name' => $name]);
            foreach ($materials as $material => $density) {
                $category->materials()->updateOrCreate(['name' => $material], ['density' => $density]);
            }
        }
    }
}
