<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\RegistroNacimiento;
use Carbon\Carbon;

class RegistroNacimientoSeeder extends Seeder
{
    public function run(): void
    {
        $registros = [
            [
                'digitador' => 'SISTEMA',
                'anio' => 2024,
                'n_libro' => 'A001',
                'n_folio' => 'F001',
                'fch_inscripcion' => Carbon::now()->subDays(30),
                'nom_nac' => 'JUAN CARLOS',
                'dni_nac' => '12345678',
                'edad_nac' => 1,
                'fch_nac' => Carbon::now()->subYear(),
                'nom_padre' => 'CARLOS PEREZ',
                'dni_padre' => '87654321',
                'edad_padre' => 35,
                'nom_madre' => 'MARIA GARCIA',
                'dni_madre' => '76543210',
                'edad_madre' => 32,
                'observacion' => 'Registro de prueba',
                'hash_verificacion' => hash('sha256', '12345678' . 'JUAN CARLOS'),
                'activo' => true,
            ],
            [
                'digitador' => 'SISTEMA',
                'anio' => 2024,
                'n_libro' => 'A001',
                'n_folio' => 'F002',
                'fch_inscripcion' => Carbon::now()->subDays(25),
                'nom_nac' => 'ANA MARIA',
                'dni_nac' => '76932518',
                'edad_nac' => 2,
                'fch_nac' => Carbon::now()->subYears(2),
                'nom_padre' => 'LUIS MARTINEZ',
                'dni_padre' => '98765432',
                'edad_padre' => 40,
                'nom_madre' => 'SOFIA RODRIGUEZ',
                'dni_madre' => '87654321',
                'edad_madre' => 38,
                'observacion' => 'Registro de prueba 2',
                'hash_verificacion' => hash('sha256', '23456789' . 'ANA MARIA'),
                'activo' => true,
            ],
            [
                'digitador' => 'SISTEMA',
                'anio' => 2024,
                'n_libro' => 'A002',
                'n_folio' => 'F001',
                'fch_inscripcion' => Carbon::now()->subDays(20),
                'nom_nac' => 'ADMIN HIJO',
                'dni_nac' => '11111111',
                'edad_nac' => 5,
                'fch_nac' => Carbon::now()->subYears(5),
                'nom_padre' => 'ADMIN PRINCIPAL',
                'dni_padre' => '00000000',
                'edad_padre' => 30,
                'nom_madre' => 'ADMIN MADRE',
                'dni_madre' => '00000001',
                'edad_madre' => 28,
                'observacion' => 'Registro para admin principal',
                'hash_verificacion' => hash('sha256', '11111111' . 'ADMIN HIJO'),
                'activo' => true,
            ],
        ];

        foreach ($registros as $registro) {
            RegistroNacimiento::create($registro);
        }

        $this->command->info('✅ ' . count($registros) . ' registros de nacimiento creados exitosamente');
    }
}
