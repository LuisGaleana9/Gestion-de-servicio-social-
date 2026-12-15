<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class EnsureRoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Rutas solo para el test, que aceptan uno o varios roles.
        Route::middleware(['web', 'auth', 'role:Admin'])->get('/_test/solo-admin', fn () => 'ok');
        Route::middleware(['web', 'auth', 'role:Admin,Profesor'])->get('/_test/admin-o-profesor', fn () => 'ok');
        Route::middleware(['web', 'role:Admin'])->get('/_test/sin-auth', fn () => 'ok');
    }

    public function test_permite_el_rol_indicado(): void
    {
        $this->actingAs(Usuario::factory()->admin()->create())
            ->get('/_test/solo-admin')->assertOk();
    }

    public function test_rechaza_otro_rol_con_403(): void
    {
        $this->actingAs(Usuario::factory()->profesor()->create())
            ->get('/_test/solo-admin')->assertForbidden();
    }

    public function test_acepta_varios_roles(): void
    {
        $this->actingAs(Usuario::factory()->admin()->create())
            ->get('/_test/admin-o-profesor')->assertOk();
        $this->actingAs(Usuario::factory()->profesor()->create())
            ->get('/_test/admin-o-profesor')->assertOk();
        $this->actingAs(Usuario::factory()->alumno()->create())
            ->get('/_test/admin-o-profesor')->assertForbidden();
    }

    public function test_sin_usuario_falla_cerrado(): void
    {
        $this->get('/_test/sin-auth')->assertForbidden();
    }
}
