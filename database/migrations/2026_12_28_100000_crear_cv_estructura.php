<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('establecimientos', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 64);
            $t->string('nombre');
            $t->timestamps();
        });

        Schema::create('convenios', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('establecimiento_id');
            $t->string('codigo', 64);
            $t->string('nombre');
            $t->date('inicio');
            $t->date('fin');
            $t->string('estado', 64);
            $t->text('fuente')->nullable();
            $t->string('archivo_firmado')->nullable();
            $t->unique(['establecimiento_id', 'codigo'], 'uq_convenios_0');
            $t->timestamps();
            $t->foreign(['establecimiento_id'], 'fk_convenios_0')->references(['id'])->on('establecimientos')->restrictOnDelete();
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE convenios ADD CONSTRAINT chk_convenios CHECK (inicio < fin)");
        }

        Schema::create('periodos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('convenio_id');
            $t->unsignedSmallInteger('numero');
            $t->date('evaluacion');
            $t->string('estado', 64);
            $t->unique(['convenio_id', 'numero'], 'uq_periodos_0');
            $t->unique(['id', 'convenio_id'], 'uq_periodos_1');
            $t->timestamps();
            $t->foreign(['convenio_id'], 'fk_periodos_0')->references(['id'])->on('convenios')->restrictOnDelete();
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE periodos ADD CONSTRAINT chk_periodos CHECK (numero > 0)");
        }

        Schema::create('miembros', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('convenio_id');
            $t->unsignedBigInteger('user_id');
            $t->string('rol', 64);
            $t->boolean('activo');
            $t->unique(['convenio_id', 'user_id', 'rol'], 'uq_miembros_0');
            $t->unique(['id', 'convenio_id'], 'uq_miembros_1');
            $t->timestamps();
            $t->foreign(['convenio_id'], 'fk_miembros_0')->references(['id'])->on('convenios')->restrictOnDelete();
            $t->foreign(['user_id'], 'fk_miembros_1')->references(['id'])->on('users')->restrictOnDelete();
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE miembros ADD CONSTRAINT chk_miembros CHECK (rol IN ('director','control_gestion','responsable'))");
        }

        Schema::create('objetivos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('convenio_id');
            $t->unsignedSmallInteger('numero');
            $t->string('nombre');
            $t->text('descripcion')->nullable();
            $t->unique(['convenio_id', 'numero'], 'uq_objetivos_0');
            $t->unique(['id', 'convenio_id'], 'uq_objetivos_1');
            $t->timestamps();
            $t->foreign(['convenio_id'], 'fk_objetivos_0')->references(['id'])->on('convenios')->restrictOnDelete();
        });

        Schema::create('indicadores', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('convenio_id');
            $t->unsignedBigInteger('objetivo_id');
            $t->unsignedBigInteger('padre_id')->nullable();
            $t->string('codigo', 64);
            $t->string('nombre');
            $t->text('descripcion')->nullable();
            $t->unsignedSmallInteger('pagina')->nullable();
            $t->unique(['convenio_id', 'codigo'], 'uq_indicadores_0');
            $t->unique(['id', 'convenio_id'], 'uq_indicadores_1');
            $t->unique(['id', 'objetivo_id', 'convenio_id'], 'uq_indicadores_2');
            $t->timestamps();
            $t->foreign(['convenio_id'], 'fk_indicadores_0')->references(['id'])->on('convenios')->restrictOnDelete();
            $t->foreign(['objetivo_id', 'convenio_id'], 'fk_indicadores_1')->references(['id', 'convenio_id'])->on('objetivos')->restrictOnDelete();
            $t->foreign(['padre_id', 'objetivo_id', 'convenio_id'], 'fk_indicadores_2')->references(['id', 'objetivo_id', 'convenio_id'])->on('indicadores')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indicadores');
        Schema::dropIfExists('objetivos');
        Schema::dropIfExists('miembros');
        Schema::dropIfExists('periodos');
        Schema::dropIfExists('convenios');
        Schema::dropIfExists('establecimientos');
    }
};
