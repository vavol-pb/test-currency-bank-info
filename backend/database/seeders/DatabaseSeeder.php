<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $now = now();

        User::query()->firstOrCreate(['email' => 'test@example.com'], [
            'name' => 'Test User',
            'password' => 'password',
        ]);

        DB::table('currencies')->upsert([
            ['code' => 'UAH', 'name' => 'Ukrainian Hryvnia', 'symbol' => 'UAH', 'is_active' => false, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'EUR', 'name' => 'Euro', 'symbol' => 'EUR', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'GBP', 'name' => 'Pound Sterling', 'symbol' => 'GBP', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'CHF', 'name' => 'Swiss Franc', 'symbol' => 'CHF', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'PLN', 'name' => 'Polish Zloty', 'symbol' => 'PLN', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ], ['code'], ['name', 'symbol', 'is_active', 'updated_at']);

        DB::table('exchange_rate_sources')->upsert([
            ['code' => 'minfin', 'name' => 'MinFin API', 'base_url' => 'https://minfin.com.ua', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'nbu', 'name' => 'National Bank of Ukraine API', 'base_url' => 'https://bank.gov.ua', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'finance_ua', 'name' => 'Finance.ua API', 'base_url' => 'https://finance.ua', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ], ['code'], ['name', 'base_url', 'is_active', 'updated_at']);

        $this->call(HistoricalBankExchangeRateSeeder::class);
    }
}
