<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Database\Seeders\UsuariosDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsuariosDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_un_usuario_por_rol_y_se_puede_ejecutar_dos_veces(): void
    {
        $this->seed(UsuariosDemoSeeder::class);
        $this->seed(UsuariosDemoSeeder::class);

        foreach (['Admin', 'Profesor', 'Alumno'] as $rol) {
            $this->assertSame(1, Usuario::where('rol', $rol)->count(), "Debe existir un solo {$rol}");
        }

        $alumno = Usuario::where('email', 'alumno@ejemplo.com')->firstOrFail();
        $this->assertTrue(Hash::check('password', $alumno->password));
        $this->assertSame(1, $alumno->alumnoServicios()->count());
    }

    public function test_no_crea_usuarios_en_produccion(): void
    {
        $this->app['env'] = 'production';

        // Se invoca el seeder directamente: el comando db:seed pediría confirmación en producción.
        $this->app->make(UsuariosDemoSeeder::class)->run();

        $this->assertSame(0, Usuario::count());
    }
}
