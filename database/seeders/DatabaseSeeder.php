<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Bank;
use App\Models\Category;
use App\Models\IncomeType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create admin user
        User::firstOrCreate(
            ['email' => 'admin@keuangan.test'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password'),
            ]
        );

        // Seed Banks
        $banks = [
            ['name' => 'BSI', 'is_cash' => false],
            ['name' => 'BCA', 'is_cash' => false],
            ['name' => 'BNI', 'is_cash' => false],
            ['name' => 'Cash', 'is_cash' => true],
        ];

        foreach ($banks as $bank) {
            Bank::firstOrCreate($bank);
        }

        // Seed Categories
        $categories = [
            ['name' => 'Makanan', 'icon' => 'heroicon-o-cake', 'color' => '#FF6B6B'],
            ['name' => 'Transport', 'icon' => 'heroicon-o-truck', 'color' => '#4ECDC4'],
            ['name' => 'Belanja', 'icon' => 'heroicon-o-shopping-cart', 'color' => '#45B7D1'],
            ['name' => 'Tabungan', 'icon' => 'heroicon-o-banknotes', 'color' => '#96CEB4'],
            ['name' => 'Hiburan', 'icon' => 'heroicon-o-film', 'color' => '#FFEAA7'],
            ['name' => 'Sedekah', 'icon' => 'heroicon-o-heart', 'color' => '#DFE6E9'],
            ['name' => 'Cicilan', 'icon' => 'heroicon-o-credit-card', 'color' => '#74B9FF'],
            ['name' => 'Pendidikan', 'icon' => 'heroicon-o-academic-cap', 'color' => '#A29BFE'],
            ['name' => 'Kesehatan', 'icon' => 'heroicon-o-heart', 'color' => '#FD79A8'],
            ['name' => 'Lainnya', 'icon' => 'heroicon-o-ellipsis-horizontal', 'color' => '#B2BEC3'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate($category);
        }

        // Seed Income Types
        $incomeTypes = [
            ['name' => 'Saldo Awal', 'is_initial_balance' => true],
            ['name' => 'Gaji', 'is_initial_balance' => false],
            ['name' => 'Bonus', 'is_initial_balance' => false],
            ['name' => 'Lainnya', 'is_initial_balance' => false],
        ];

        foreach ($incomeTypes as $incomeType) {
            IncomeType::firstOrCreate($incomeType);
        }
    }
}
