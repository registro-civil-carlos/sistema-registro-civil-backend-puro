<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DocumentPriceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        \App\Models\DocumentPrice::updateOrCreate(
            ['document_type' => 'nacimiento'],
            ['price' => 10.00, 'active' => true]
        );

        \App\Models\DocumentPrice::updateOrCreate(
            ['document_type' => 'matrimonio'],
            ['price' => 15.00, 'active' => true]
        );

        \App\Models\DocumentPrice::updateOrCreate(
            ['document_type' => 'defuncion'],
            ['price' => 12.00, 'active' => true]
        );

        \App\Models\DocumentPrice::updateOrCreate(
            ['document_type' => 'otros'],
            ['price' => 8.00, 'active' => true]
        );
    }
}
