<?php

namespace Tests\Feature;

use App\Models\Actividad;
use App\Models\AlumnoServicio;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * IDOR (Insecure Direct Object Reference): un usuario no debe poder leer ni
 * modificar recursos de otro usuario de su mismo rol cambiando el id en la URL.
 */
class VerificacionPropiedadTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crea un profesor con un servicio, un alumno inscrito como "Adelantando"
     * y una actividad activa asignada a ese alumno.
     *
     * @return array{profesor: Usuario, servicio: Servicio, alumno: Usuario, actividad: Actividad}
     */
    private function escenario(): array
    {
        $profesor = Usuario::factory()->profesor()->create();
        $servicio = Servicio::create([
            'nombre' => 'Servicio de '.$profesor->nombre,
            'descripcion' => 'Descripcion original',
            'id_profesor' => $profesor->id_usuario,
        ]);

        $alumno = Usuario::factory()->alumno()->create(['profesor_id' => $profesor->id_usuario]);
        $inscripcion = AlumnoServicio::create([
            'id_alumno' => $alumno->id_usuario,
            'id_servicio' => $servicio->id_servicio,
            'tipo_servicio' => 'Adelantando',
            'fecha_inicio' => now()->toDateString(),
        ]);

        $actividad = Actividad::create([
            'actividad' => 'Actividad de '.$alumno->nombre,
            'estado' => 'Activa',
            'fecha_limite' => now()->addWeek()->toDateString(),
            'id_servicio' => $servicio->id_servicio,
            'id_alumno_servicio' => $inscripcion->id,
        ]);

        return compact('profesor', 'servicio', 'alumno', 'actividad');
    }

    public function test_un_alumno_ve_su_propia_actividad(): void
    {
        ['alumno' => $alumno, 'actividad' => $actividad] = $this->escenario();

        $this->actingAs($alumno)
            ->get(route('alumno.actividad.show', $actividad->id_actividad))
            ->assertOk();
    }

    public function test_un_alumno_no_puede_ver_la_actividad_de_otro_alumno(): void
    {
        $mio = $this->escenario();
        $ajeno = $this->escenario();

        $this->actingAs($mio['alumno'])
            ->get(route('alumno.actividad.show', $ajeno['actividad']->id_actividad))
            ->assertForbidden();
    }

    public function test_un_alumno_hace_check_in_en_su_propia_actividad(): void
    {
        ['alumno' => $alumno, 'actividad' => $actividad] = $this->escenario();

        $this->actingAs($alumno)
            ->post(route('alumno.actividad.checkin', $actividad->id_actividad))
            ->assertRedirect();

        $this->assertDatabaseHas('horas', ['id_actividad' => $actividad->id_actividad]);
    }

    public function test_un_alumno_no_puede_hacer_check_in_en_la_actividad_de_otro_alumno(): void
    {
        $mio = $this->escenario();
        $ajeno = $this->escenario();

        $this->actingAs($mio['alumno'])
            ->post(route('alumno.actividad.checkin', $ajeno['actividad']->id_actividad))
            ->assertForbidden();

        $this->assertDatabaseMissing('horas', ['id_actividad' => $ajeno['actividad']->id_actividad]);
    }

    public function test_un_profesor_edita_su_propio_servicio(): void
    {
        ['profesor' => $profesor, 'servicio' => $servicio] = $this->escenario();

        $this->actingAs($profesor)
            ->get(route('servicios.edit', $servicio->id_servicio))
            ->assertOk();

        $this->actingAs($profesor)
            ->put(route('servicios.update', $servicio->id_servicio), ['nombre' => 'Nombre nuevo'])
            ->assertRedirect(route('servicios.index'));

        $this->assertDatabaseHas('servicios', ['id_servicio' => $servicio->id_servicio, 'nombre' => 'Nombre nuevo']);
    }

    public function test_un_profesor_no_puede_editar_el_servicio_de_otro_profesor(): void
    {
        $mio = $this->escenario();
        $ajeno = $this->escenario();
        $idAjeno = $ajeno['servicio']->id_servicio;

        // 404 en lugar de 403: no se revela si el servicio existe.
        $this->actingAs($mio['profesor'])
            ->get(route('servicios.edit', $idAjeno))
            ->assertNotFound();

        $this->actingAs($mio['profesor'])
            ->put(route('servicios.update', $idAjeno), ['nombre' => 'Secuestrado'])
            ->assertNotFound();

        $this->assertDatabaseHas('servicios', ['id_servicio' => $idAjeno, 'nombre' => $ajeno['servicio']->nombre]);
    }

    public function test_un_profesor_no_puede_borrar_el_servicio_de_otro_profesor(): void
    {
        $mio = $this->escenario();
        $ajeno = $this->escenario();

        $this->actingAs($mio['profesor'])
            ->delete(route('servicios.destroy', $ajeno['servicio']->id_servicio))
            ->assertNotFound();

        $this->assertDatabaseHas('servicios', ['id_servicio' => $ajeno['servicio']->id_servicio]);
    }

    public function test_un_profesor_crea_una_actividad_para_su_propio_alumno(): void
    {
        $mio = $this->escenario();
        $inscripcion = $mio['actividad']->id_alumno_servicio;

        $this->actingAs($mio['profesor'])->post(route('profesor.actividades.store'), [
            'id_servicio' => $mio['servicio']->id_servicio,
            'actividad' => 'Nueva actividad',
            'fecha_limite' => now()->addWeek()->toDateString(),
            'id_alumno_servicio' => $inscripcion,
        ])->assertRedirect(route('profesor.actividades.index'));

        $this->assertDatabaseHas('actividades', ['actividad' => 'Nueva actividad', 'id_alumno_servicio' => $inscripcion]);
    }

    public function test_un_profesor_no_puede_asignar_una_actividad_al_alumno_de_otro_profesor(): void
    {
        $mio = $this->escenario();
        $ajeno = $this->escenario();

        $this->actingAs($mio['profesor'])->post(route('profesor.actividades.store'), [
            'id_servicio' => $mio['servicio']->id_servicio,
            'actividad' => 'Actividad inyectada',
            'fecha_limite' => now()->addWeek()->toDateString(),
            'id_alumno_servicio' => $ajeno['actividad']->id_alumno_servicio,
        ])->assertSessionHasErrors('id_alumno_servicio');

        $this->assertDatabaseMissing('actividades', ['actividad' => 'Actividad inyectada']);
    }

    public function test_un_profesor_no_puede_reasignar_su_actividad_al_alumno_de_otro_profesor(): void
    {
        $mio = $this->escenario();
        $ajeno = $this->escenario();
        $actividad = $mio['actividad'];

        $this->actingAs($mio['profesor'])->put(route('profesor.actividades.update', $actividad->id_actividad), [
            'actividad' => 'Reasignada',
            'fecha_limite' => now()->addWeek()->toDateString(),
            'id_alumno_servicio' => $ajeno['actividad']->id_alumno_servicio,
        ])->assertSessionHasErrors('id_alumno_servicio');

        $this->assertDatabaseHas('actividades', [
            'id_actividad' => $actividad->id_actividad,
            'actividad' => $actividad->actividad,
            'id_alumno_servicio' => $actividad->id_alumno_servicio,
        ]);
    }
}
