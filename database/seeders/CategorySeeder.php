<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Category::insert([
            ['name' => 'Plastiques recyclables', 'description' => 'tout objets plastiques recyclables'],
            ['name' => 'Vêtements inutilisés', 'description' => 'tout vêtements ou objets de mode'],
        ]);
    }
}
