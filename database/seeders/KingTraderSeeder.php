<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Safe to run repeatedly: only creates what is missing, never touches existing rows.
 *   php artisan db:seed --class=KingTraderSeeder
 */
class KingTraderSeeder extends Seeder
{

public function run(): void
{
    User::updateOrCreate(
        ['email' => 'admin@kingtrader.com'],
        [
            'name' => 'UMAR GUL',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]
    );

    foreach ([
        'Medicines', 'Injections & IV Fluids', 'Surgical Instruments',
        'Surgical Disposables', 'Dressings & Bandages', 'Gloves & Masks',
        'Diagnostic Equipment', 'Hospital Furniture & Equipment',
    ] as $name) {
        Category::firstOrCreate(['name' => $name]);
    }



        foreach ([
            'Medicines', 'Injections & IV Fluids', 'Surgical Instruments', 'Surgical Disposables',
            'Dressings & Bandages', 'Gloves & Masks', 'Diagnostic Equipment', 'Hospital Furniture & Equipment',
        ] as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}
