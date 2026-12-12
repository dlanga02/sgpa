<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@sgpa.test']);

        $admin->forceFill([
            'name'      => 'Super Admin',
            'password'  => Hash::make('Admin@12345'),
            'is_active' => true,
        ])->save();

        $admin->syncRoles(['Super Administrador']);
    }
}