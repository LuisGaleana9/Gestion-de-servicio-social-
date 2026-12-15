<?php

namespace Database\Factories;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    protected $model = Usuario::class;

    /**
     * Contrasena compartida: se hashea una sola vez por proceso para que los tests sean rapidos.
     */
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nombre' => fake()->firstName(),
            'apellidos_p' => fake()->lastName(),
            'apellidos_m' => fake()->lastName(),
            'matricula' => strtoupper(fake()->unique()->bothify('########?')),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'rol' => 'Alumno',
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['rol' => 'Admin']);
    }

    public function profesor(): static
    {
        return $this->state(fn () => ['rol' => 'Profesor']);
    }

    public function alumno(): static
    {
        return $this->state(fn () => ['rol' => 'Alumno']);
    }
}
