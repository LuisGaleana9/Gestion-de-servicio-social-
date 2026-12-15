<?php

use App\Http\Controllers\ActividadController;
use App\Http\Controllers\AlumnoController;
use App\Http\Controllers\DependenciaController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PanelAlumnoController;
use App\Http\Controllers\ProfesorActividadController;
use App\Http\Controllers\ProfesorController;
use App\Http\Controllers\ProfesorRevisionController;
use App\Http\Controllers\ServicioController;
use Illuminate\Support\Facades\Route;

// Rutas publicas del sistema
// La raiz redirige al formulario de inicio de sesion
Route::get('/', function () {
    return redirect()->route('login');
});

// Autenticacion basica
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout']);

// Cada panel exige sesion iniciada ('auth') y el rol correspondiente ('role').
// Cualquier ruta nueva dentro de un grupo hereda esa proteccion.

// Admin: panel y recursos base
Route::middleware(['auth', 'role:Admin'])->prefix('admin')->group(function () {
    Route::view('/', 'admin.index');

    Route::resource('profesores', ProfesorController::class)->except('show');
    Route::resource('dependencias', DependenciaController::class)->except('show');
});

// Alumno: pagina principal, actividades y reporte
Route::middleware(['auth', 'role:Alumno'])->group(function () {
    Route::get('/usuario', [PanelAlumnoController::class, 'index']);

    Route::prefix('alumno')->name('alumno.')->group(function () {
        Route::get('/actividades/{id}', [ActividadController::class, 'show'])->name('actividad.show');
        Route::post('/actividades/{id}/check-in', [ActividadController::class, 'checkIn'])->name('actividad.checkin');
        Route::post('/actividades/{id}/check-out', [ActividadController::class, 'checkOut'])->name('actividad.checkout');
        Route::post('/actividades/{id}/realizada', [ActividadController::class, 'marcarRealizada'])->name('actividad.realizada');
        Route::post('/actividades/{id}/revision', [ActividadController::class, 'enviarRevision'])->name('actividad.revision');
        Route::post('/actividades/{id}/cancelar-revision', [ActividadController::class, 'cancelarRevision'])->name('actividad.cancelar');
        Route::get('/reporte', [ActividadController::class, 'reporte'])->name('reporte');
    });
});

// Profesor: panel, alumnos, servicios, actividades y revisiones
Route::middleware(['auth', 'role:Profesor'])->prefix('profesor')->group(function () {
    Route::view('/', 'profesor.index');

    Route::resource('alumnos', AlumnoController::class)->except('show');
    Route::resource('servicios', ServicioController::class)->except('show');

    // Gestion de actividades
    Route::name('profesor.actividades.')->group(function () {
        Route::get('/actividades', [ProfesorActividadController::class, 'index'])->name('index');
        Route::get('/actividades/crear', [ProfesorActividadController::class, 'create'])->name('create');
        Route::post('/actividades', [ProfesorActividadController::class, 'store'])->name('store');
        Route::get('/actividades/{id}/editar', [ProfesorActividadController::class, 'edit'])->name('edit');
        Route::put('/actividades/{id}', [ProfesorActividadController::class, 'update'])->name('update');
        Route::delete('/actividades/{id}', [ProfesorActividadController::class, 'destroy'])->name('destroy');
    });

    // Revision y aprobacion de actividades
    Route::get('/revisiones', [ProfesorRevisionController::class, 'index'])->name('profesor.revisiones');
    Route::post('/revisiones/{id}/aprobar', [ProfesorRevisionController::class, 'aprobar'])->name('profesor.revisiones.aprobar');
    Route::post('/revisiones/{id}/rechazar', [ProfesorRevisionController::class, 'rechazar'])->name('profesor.revisiones.rechazar');
    Route::delete('/revisiones/horas/{idHora}', [ProfesorRevisionController::class, 'rechazarHora'])->name('profesor.revisiones.horas.rechazar');
});
