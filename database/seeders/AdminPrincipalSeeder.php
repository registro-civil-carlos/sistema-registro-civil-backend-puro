<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminPrincipalSeeder extends Seeder
{
    public function run(): void
    {
        // Verificar si ya existe un admin principal
        if (!User::where('tipo', 'admin_principal')->exists()) {
            User::create([
                'dni' => '00000000',
                'email' => 'admin@registrocivil.gob',
                'telefono' => '+1234567890',
                'password' => Hash::make('Admin123!'),
                'tipo' => 'admin_principal',
                'verificado' => true,
                'email_verified_at' => now(),
            ]);

            $this->command->info('✅ Admin principal creado exitosamente');
            $this->command->info('📧 Email: admin@registrocivil.gob');
            $this->command->info('🔑 Password: Admin123!');
        } else {
            $this->command->info('⚠️  El admin principal ya existe');
        }
    }
}
