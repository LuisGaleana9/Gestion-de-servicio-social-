<?php

namespace Database\Seeders;

use App\Models\AlumnoServicio;
use App\Models\Dependencia;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Un usuario de ejemplo por rol, para desarrollo y demostraciones.
 * Contrasena de las tres cuentas: "password". Nunca se ejecuta en produccion.
 */
class UsuariosDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('UsuariosDemoSeeder omitido: no se crean cuentas con contraseña conocida en producción.');

            return;
        }

        $password = Hash::make('password');

        Usuario::updateOrCreate(['email' => 'admin@ejemplo.com'], [
            'nombre' => 'Ana',
            'apellidos_p' => 'Administradora',
            'matricula' => 'ADMIN01',
            'password' => $password,
            'rol' => 'Admin',
        ]);

        $dependencia = Dependencia::firstOrCreate(['nombre' => 'Laboratorio de Computación']);

        $profesor = Usuario::updateOrCreate(['email' => 'profesor@ejemplo.com'], [
            'nombre' => 'Pedro',
            'apellidos_p' => 'Profesor',
            'matricula' => 'PROF01',
            'password' => $password,
            'rol' => 'Profesor',
            'id_dependencia' => $dependencia->id_dependencia,
        ]);

        $servicio = Servicio::firstOrCreate(
            ['nombre' => 'Soporte técnico', 'id_profesor' => $profesor->id_usuario],
            ['descripcion' => 'Servicio de ejemplo creado por el seeder.'],
        );

        $alumno = Usuario::updateOrCreate(['email' => 'alumno@ejemplo.com'], [
            'nombre' => 'Laura',
            'apellidos_p' => 'Alumna',
            'matricula' => 'ALUM01',
            'password' => $password,
            'rol' => 'Alumno',
            'profesor_id' => $profesor->id_usuario,
        ]);

        AlumnoServicio::firstOrCreate(
            ['id_alumno' => $alumno->id_usuario, 'id_servicio' => $servicio->id_servicio],
            ['tipo_servicio' => 'Adelantando', 'fecha_inicio' => now()->toDateString()],
        );
    }
}
