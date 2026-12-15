<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Control de acceso por rol (OWASP A01: Broken Access Control).
 * Estar autenticado no basta: cada panel solo debe abrirse para su rol.
 */
class AccesoPorRolTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_invitado_es_redirigido_al_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/profesor')->assertRedirect(route('login'));
        $this->get('/usuario')->assertRedirect(route('login'));
    }

    public function test_un_alumno_no_puede_ver_la_lista_de_profesores(): void
    {
        $alumno = Usuario::factory()->alumno()->create();

        $this->actingAs($alumno)->get('/admin/profesores')->assertForbidden();
    }

    public function test_un_alumno_no_puede_crear_un_profesor(): void
    {
        $alumno = Usuario::factory()->alumno()->create();

        $this->actingAs($alumno)->post('/admin/profesores', [
            'nombre' => 'Intruso',
            'apellidos_p' => 'Escalada',
            'matricula' => 'HACK01',
            'email' => 'intruso@ejemplo.com',
            'password' => 'secreto123',
        ])->assertForbidden();

        $this->assertDatabaseMissing('usuarios', ['email' => 'intruso@ejemplo.com']);
    }

    public function test_un_profesor_no_puede_entrar_al_panel_de_admin(): void
    {
        $profesor = Usuario::factory()->profesor()->create();

        $this->actingAs($profesor)->get('/admin')->assertForbidden();
    }

    public function test_un_admin_no_puede_entrar_a_los_servicios_del_profesor(): void
    {
        $admin = Usuario::factory()->admin()->create();

        $this->actingAs($admin)->get('/profesor/servicios')->assertForbidden();
    }

    public function test_un_profesor_no_puede_entrar_al_panel_del_alumno(): void
    {
        $profesor = Usuario::factory()->profesor()->create();

        $this->actingAs($profesor)->get('/usuario')->assertForbidden();
        $this->actingAs($profesor)->get('/alumno/reporte')->assertForbidden();
    }

    public function test_el_admin_entra_a_su_panel(): void
    {
        $admin = Usuario::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/profesores')->assertOk();
    }

    public function test_el_profesor_entra_a_su_panel(): void
    {
        $profesor = Usuario::factory()->profesor()->create();

        $this->actingAs($profesor)->get('/profesor')->assertOk();
        $this->actingAs($profesor)->get('/profesor/servicios')->assertOk();
    }

    public function test_el_alumno_entra_a_su_panel(): void
    {
        $alumno = Usuario::factory()->alumno()->create();

        $this->actingAs($alumno)->get('/usuario')->assertOk();
    }
}
