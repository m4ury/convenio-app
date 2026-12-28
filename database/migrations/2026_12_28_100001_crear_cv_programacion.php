<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('convenio_id');
            $t->unsignedBigInteger('periodo_id');
            $t->unsignedBigInteger('indicador_id');
            $t->date('desde')->nullable();
            $t->date('hasta')->nullable();
            $t->string('calendario');
            $t->string('metodo');
            $t->decimal('meta', 20, 6)->nullable();
            $t->string('unidad');
            $t->decimal('umbral', 20, 6)->nullable();
            $t->decimal('peso_global', 20, 6)->nullable();
            $t->decimal('peso_interno', 20, 6)->nullable();
            $t->json('parametros')->nullable();
            $t->text('pendiente')->nullable();
            $t->unique(['periodo_id', 'indicador_id'], 'uq_metas_0');
            $t->unique(['id', 'convenio_id'], 'uq_metas_1');
            $t->timestamps();
            $t->foreign(['convenio_id'], 'fk_metas_0')->references(['id'])->on('convenios')->restrictOnDelete();
            $t->foreign(['periodo_id', 'convenio_id'], 'fk_metas_1')->references(['id', 'convenio_id'])->on('periodos')->restrictOnDelete();
            $t->foreign(['indicador_id', 'convenio_id'], 'fk_metas_2')->references(['id', 'convenio_id'])->on('indicadores')->restrictOnDelete();
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE metas ADD CONSTRAINT chk_metas CHECK (((peso_global IS NULL AND peso_interno BETWEEN 0 AND 100 AND peso_interno IS NOT NULL)
                OR (peso_interno IS NULL AND peso_global BETWEEN 0 AND 100 AND peso_global IS NOT NULL))
                AND ((desde IS NULL AND hasta IS NULL) OR (desde IS NOT NULL AND hasta IS NOT NULL AND desde <= hasta)))");
        }

        Schema::create('asignaciones', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('convenio_id');
            $t->unsignedBigInteger('meta_id');
            $t->unsignedBigInteger('miembro_id');
            $t->unique(['meta_id', 'miembro_id'], 'uq_asignaciones_0');
            $t->index(['miembro_id', 'meta_id']);
            $t->timestamps();
            $t->foreign(['convenio_id'], 'fk_asignaciones_0')->references(['id'])->on('convenios')->restrictOnDelete();
            $t->foreign(['meta_id', 'convenio_id'], 'fk_asignaciones_1')->references(['id', 'convenio_id'])->on('metas')->restrictOnDelete();
            $t->foreign(['miembro_id', 'convenio_id'], 'fk_asignaciones_2')->references(['id', 'convenio_id'])->on('miembros')->restrictOnDelete();
        });

        Schema::create('cortes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('meta_id');
            $t->string('codigo', 64);
            $t->date('vence')->nullable();
            $t->decimal('minimo', 20, 6)->nullable();
            $t->text('instrucciones')->nullable();
            $t->unique(['meta_id', 'codigo'], 'uq_cortes_0');
            $t->unique(['id', 'meta_id'], 'uq_cortes_1');
            $t->timestamps();
            $t->foreign(['meta_id'], 'fk_cortes_0')->references(['id'])->on('metas')->restrictOnDelete();
        });

        Schema::create('requisitos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('corte_id');
            $t->string('codigo', 64);
            $t->string('nombre');
            $t->boolean('obligatorio');
            $t->date('plazo')->nullable();
            $t->text('detalle')->nullable();
            $t->unique(['corte_id', 'codigo'], 'uq_requisitos_0');
            $t->unique(['id', 'corte_id'], 'uq_requisitos_1');
            $t->timestamps();
            $t->foreign(['corte_id'], 'fk_requisitos_0')->references(['id'])->on('cortes')->restrictOnDelete();
        });

        Schema::create('variables', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('meta_id');
            $t->string('codigo', 64);
            $t->string('nombre');
            $t->string('unidad');
            $t->decimal('coeficiente', 20, 6)->nullable();
            $t->unique(['meta_id', 'codigo'], 'uq_variables_0');
            $t->unique(['id', 'meta_id'], 'uq_variables_1');
            $t->timestamps();
            $t->foreign(['meta_id'], 'fk_variables_0')->references(['id'])->on('metas')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('variables');
        Schema::dropIfExists('requisitos');
        Schema::dropIfExists('cortes');
        Schema::dropIfExists('asignaciones');
        Schema::dropIfExists('metas');
    }
};
