<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\AlumnoServicio;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class PanelAlumnoController extends Controller
{
    // Pagina principal del alumno: actividades y progreso de horas
    public function index()
    {
        $user = Auth::user();

        // Obtener inscripciones del alumno
        $inscripciones = AlumnoServicio::where('id_alumno', $user->id_usuario)->get();

        // Actividades del alumno
        $actividades = Actividad::with(['servicio', 'horas', 'alumnoServicio'])
            ->where('estado', '!=', 'Rechazada')
            ->whereIn('id_alumno_servicio', $inscripciones->pluck('id'))
            ->orderBy('fecha_limite', 'asc')
            ->get();

        $actividades->each(function ($a) use ($inscripciones) {
            // Determinar tipo de servicio para este alumno
            $as = $inscripciones->firstWhere('id', $a->id_alumno_servicio);
            $tipoServicio = $as ? $as->tipo_servicio : 'Regular';
            $a->tipo_servicio_alumno = $tipoServicio;

            if ($tipoServicio === 'Adelantando' && $as) {
                $asId = $as->id;

                $horasAlumno = $a->horas->where('id_alumno_servicio', $asId);
                $a->total_minutos_calculados = (int) $horasAlumno->reduce(function ($carry, $h) {
                    if ($h->hora_final) {
                        $inicio = Carbon::parse($h->hora_inicio);
                        $fin = Carbon::parse($h->hora_final);
                        $carry += $inicio->diffInMinutes($fin);
                    }
                    return $carry;
                }, 0);
            }
        });

        $mostrarProgreso = $actividades->contains(function ($a) {
            return $a->tipo_servicio_alumno === 'Adelantando';
        });

        $totalMinutos = $actividades->filter(function ($a) {
            return $a->tipo_servicio_alumno === 'Adelantando' && $a->estado === 'Aprobada';
        })->sum(function ($a) {
            return $a->total_minutos_calculados ?? 0;
        });

        $totalHoras = intdiv($totalMinutos, 60);
        $minutosRestantes = $totalMinutos % 60;
        $metaHoras = 480;
        $totalHorasDec = $totalMinutos / 60;
        $porcentaje = $metaHoras > 0 ? min(100, round(($totalHorasDec / $metaHoras) * 100, 1)) : 0;

        return view('alumno.index', [
            'actividades' => $actividades,
            'totalHoras' => $totalHoras,
            'totalMinutos' => $minutosRestantes,
            'porcentaje' => $porcentaje,
            'metaHoras' => $metaHoras,
            'mostrarProgreso' => $mostrarProgreso,
        ]);
    }
}
