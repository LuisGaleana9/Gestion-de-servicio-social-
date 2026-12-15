<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // MODIFY COLUMN solo existe en MySQL/MariaDB. En otros drivers (p. ej. SQLite en los tests)
        // se usa el Schema Builder, que sabe recrear la columna.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            DB::statement("ALTER TABLE actividades MODIFY COLUMN estado ENUM('Aprobada','Activa','Rechazada','En Revisión') DEFAULT 'Activa'");
            return;
        }

        Schema::table('actividades', function (Blueprint $table) {
            $table->enum('estado', ['Aprobada', 'Activa', 'Rechazada', 'En Revisión'])->default('Activa')->change();
        });
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            DB::statement("ALTER TABLE actividades MODIFY COLUMN estado ENUM('Aprobada','Activa','Rechazada') DEFAULT 'Activa'");
            return;
        }

        Schema::table('actividades', function (Blueprint $table) {
            $table->enum('estado', ['Aprobada', 'Activa', 'Rechazada'])->default('Activa')->change();
        });
    }
};
