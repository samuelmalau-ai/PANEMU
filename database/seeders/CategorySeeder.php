<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Sayuran', 'slug' => 'sayuran'],
            ['name' => 'Buah-buahan', 'slug' => 'buah-buahan'],
            ['name' => 'Beras dan biji-bijian', 'slug' => 'beras-dan-biji-bijian'],
            ['name' => 'Umbi-umbian', 'slug' => 'umbi-umbian'],
            ['name' => 'Rempah', 'slug' => 'rempah'],
            ['name' => 'Komoditas pertanian lainnya', 'slug' => 'komoditas-pertanian-lainnya'],
        ];

        foreach ($categories as $sortOrder => $category) {
            Category::firstOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'is_active' => true,
                    'sort_order' => $sortOrder,
                ]
            );
        }
    }
}
