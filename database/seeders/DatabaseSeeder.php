<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Données minimales : compte administrateur + paramètres par défaut. */
    public function run(): void
    {
        User::firstOrCreate(['email' => 'admin@vacataires.local'], [
            'name' => 'Administrateur',
            'password' => 'Admin@2026',
            'role' => 'admin',
            'locale' => 'fr',
        ]);

        foreach (Setting::DEFAULTS as $key => $value) {
            if ($value !== null && ! Setting::where('key', $key)->exists()) {
                Setting::set($key, $value);
            }
        }
    }
}
