<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('especies', function (Blueprint $table) {
            $table->increments('id_especie');
            $table->string('nombre_especie', 50);
        });

        Schema::create('razas', function (Blueprint $table) {
            $table->increments('id_raza');
            $table->unsignedInteger('id_especie');
            $table->string('nombre_raza', 100);
            $table->foreign('id_especie')->references('id_especie')->on('especies')->onDelete('cascade');
        });

        Schema::create('clientes', function (Blueprint $table) {
            $table->increments('id_cliente');
            $table->string('nombre', 100);
            $table->string('apellido', 100);
            $table->string('telefono', 20)->nullable();
            $table->string('correo', 150)->nullable();
            $table->text('direccion')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('veterinarios', function (Blueprint $table) {
            $table->increments('id_veterinario');
            $table->string('nombre', 100);
            $table->string('apellido', 100);
            $table->string('numero_licencia', 50)->unique()->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('mascotas', function (Blueprint $table) {
            $table->increments('id_mascota');
            $table->unsignedInteger('id_cliente');
            $table->unsignedInteger('id_especie');
            $table->unsignedInteger('id_raza');
            $table->string('nombre', 100);
            $table->date('fecha_nacimiento')->nullable();
            $table->enum('sexo', ['M', 'F']);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->foreign('id_cliente')->references('id_cliente')->on('clientes');
            $table->foreign('id_especie')->references('id_especie')->on('especies');
            $table->foreign('id_raza')->references('id_raza')->on('razas');
        });

        Schema::create('citas', function (Blueprint $table) {
            $table->increments('id_cita');
            $table->unsignedInteger('id_mascota');
            $table->unsignedInteger('id_veterinario')->nullable();
            $table->dateTime('fecha_hora');
            $table->text('motivo')->nullable();
            $table->enum('estado', ['Programada', 'Completada', 'Cancelada'])->default('Programada');
            $table->unsignedInteger('id_consulta')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('id_mascota')->references('id_mascota')->on('mascotas');
            $table->foreign('id_veterinario')->references('id_veterinario')->on('veterinarios');
        });

        Schema::create('jornada_grooming', function (Blueprint $table) {
            $table->increments('id_jornada');
            $table->date('fecha_operativa')->unique();
            $table->enum('estado', ['Abierta', 'Cerrada'])->default('Abierta');
            $table->dateTime('fecha_apertura')->useCurrent();
            $table->dateTime('fecha_cierre')->nullable();
            $table->unsignedBigInteger('id_usuario_apertura');
            $table->unsignedBigInteger('id_usuario_cierre')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('grooming', function (Blueprint $table) {
            $table->increments('id_grooming');
            $table->unsignedInteger('id_jornada');
            $table->unsignedInteger('id_mascota');
            $table->integer('numero_turno');
            $table->string('tipo_servicio', 100)->nullable();
            $table->text('notas_estetica')->nullable();
            $table->dateTime('fecha_servicio')->useCurrent();
            $table->enum('estado', ['En Proceso', 'Completada', 'Cancelada'])->default('En Proceso');
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('id_jornada')->references('id_jornada')->on('jornada_grooming');
            $table->foreign('id_mascota')->references('id_mascota')->on('mascotas');
            $table->unique(['id_jornada', 'numero_turno'], 'uq_grooming_jornada_turno');
        });

        Schema::create('expedientes', function (Blueprint $table) {
            $table->increments('id_expediente');
            $table->unsignedInteger('id_mascota')->unique();
            $table->text('alergias')->nullable();
            $table->text('notas_cronicas')->nullable();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->foreign('id_mascota')->references('id_mascota')->on('mascotas');
        });

        Schema::create('consultas', function (Blueprint $table) {
            $table->increments('id_consulta');
            $table->unsignedInteger('id_mascota');
            $table->unsignedInteger('id_veterinario');
            $table->dateTime('fecha_consulta')->useCurrent();
            $table->decimal('peso_kg', 5, 2)->nullable();
            $table->decimal('temperatura_c', 4, 1)->nullable();
            $table->text('motivo')->nullable();
            $table->text('diagnostico')->nullable();
            $table->text('tratamiento_aplicado')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->foreign('id_mascota')->references('id_mascota')->on('mascotas');
            $table->foreign('id_veterinario')->references('id_veterinario')->on('veterinarios');
        });

        Schema::create('recetas', function (Blueprint $table) {
            $table->increments('id_receta');
            $table->unsignedInteger('id_consulta');
            $table->text('indicaciones_generales')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('id_consulta')->references('id_consulta')->on('consultas');
        });

        Schema::create('detalle_receta', function (Blueprint $table) {
            $table->increments('id_detalle_receta');
            $table->unsignedInteger('id_receta');
            $table->string('medicamento', 150);
            $table->string('dosis', 50)->nullable();
            $table->string('frecuencia', 100)->nullable();
            $table->string('duracion', 50)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('id_receta')->references('id_receta')->on('recetas');
        });

        Schema::create('hospitalizaciones', function (Blueprint $table) {
            $table->increments('id_hospitalizacion');
            $table->unsignedInteger('id_mascota');
            $table->unsignedInteger('id_veterinario');
            $table->dateTime('fecha_ingreso')->useCurrent();
            $table->dateTime('fecha_alta')->nullable();
            $table->text('motivo_ingreso')->nullable();
            $table->enum('estado', ['Internado', 'Alta', 'Observacion'])->default('Internado');
            $table->text('cuidados_especiales')->nullable();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->foreign('id_mascota')->references('id_mascota')->on('mascotas');
            $table->foreign('id_veterinario')->references('id_veterinario')->on('veterinarios');
        });

        Schema::create('detalle_expediente', function (Blueprint $table) {
            $table->increments('id_registro');
            $table->unsignedInteger('id_expediente');
            $table->string('tipo_evento', 50)->nullable();
            $table->unsignedInteger('referencia_id')->nullable();
            $table->text('resumen_evento')->nullable();
            $table->dateTime('fecha_evento')->useCurrent();
            $table->foreign('id_expediente')->references('id_expediente')->on('expedientes');
        });

        Schema::create('vacunas', function (Blueprint $table) {
            $table->increments('id_vacuna');
            $table->unsignedInteger('id_mascota');
            $table->unsignedInteger('id_consulta')->nullable();
            $table->string('nombre_vacuna', 100);
            $table->date('fecha_aplicacion');
            $table->date('proxima_dosis')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('id_mascota')->references('id_mascota')->on('mascotas');
            $table->foreign('id_consulta')->references('id_consulta')->on('consultas')->nullOnDelete();
        });

        Schema::create('desparasitaciones', function (Blueprint $table) {
            $table->increments('id_desparasitacion');
            $table->unsignedInteger('id_mascota');
            $table->unsignedInteger('id_consulta')->nullable();
            $table->enum('tipo', ['Interna', 'Externa', 'Ambas'])->default('Interna');
            $table->string('producto', 100);
            $table->date('fecha_aplicacion');
            $table->date('proxima_aplicacion')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('id_mascota')->references('id_mascota')->on('mascotas');
            $table->foreign('id_consulta')->references('id_consulta')->on('consultas')->nullOnDelete();
        });

        Schema::create('consultas_archivos', function (Blueprint $table) {
            $table->increments('id_archivo');
            $table->unsignedInteger('id_consulta');
            $table->string('ruta_archivo', 500);
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('id_consulta')->references('id_consulta')->on('consultas')->cascadeOnDelete();
        });

        Schema::create('reserva_grooming', function (Blueprint $table) {
            $table->increments('id_reserva');
            $table->unsignedInteger('id_mascota');
            $table->unsignedInteger('id_grooming')->nullable();
            $table->dateTime('fecha_hora');
            $table->text('motivo')->nullable();
            $table->enum('estado', ['Programada', 'Completada', 'Cancelada'])->default('Programada');
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('id_mascota')->references('id_mascota')->on('mascotas');
            $table->foreign('id_grooming')->references('id_grooming')->on('grooming')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reserva_grooming');
        Schema::dropIfExists('consultas_archivos');
        Schema::dropIfExists('desparasitaciones');
        Schema::dropIfExists('vacunas');
        Schema::dropIfExists('detalle_expediente');
        Schema::dropIfExists('hospitalizaciones');
        Schema::dropIfExists('detalle_receta');
        Schema::dropIfExists('recetas');
        Schema::dropIfExists('consultas');
        Schema::dropIfExists('expedientes');
        Schema::dropIfExists('grooming');
        Schema::dropIfExists('jornada_grooming');
        Schema::dropIfExists('citas');
        Schema::dropIfExists('mascotas');
        Schema::dropIfExists('razas');
        Schema::dropIfExists('especies');
        Schema::dropIfExists('veterinarios');
        Schema::dropIfExists('clientes');
    }
};
