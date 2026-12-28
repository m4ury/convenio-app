<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mediciones', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('meta_id');
            $t->unsignedBigInteger('corte_id');
            $t->unsignedSmallInteger('version');
            $t->unsignedBigInteger('autor_id');
            $t->string('estado', 64);
            $t->decimal('numerador', 20, 6)->nullable();
            $t->decimal('denominador', 20, 6)->nullable();
            $t->decimal('resultado', 20, 6)->nullable();
            $t->decimal('cumplimiento', 20, 6)->nullable();
            $t->decimal('puntaje', 20, 6)->nullable();
            $t->text('observaciones')->nullable();
            $t->dateTime('enviado_at')->nullable();
            $t->json('regla_aplicada')->nullable();
            $t->unique(['corte_id', 'version'], 'uq_mediciones_0');
            $t->unique(['id', 'corte_id'], 'uq_mediciones_1');
            $t->unique(['id', 'meta_id'], 'uq_mediciones_2');
            $t->index(['estado', 'enviado_at']);
            $t->timestamps();
            $t->foreign(['meta_id'], 'fk_mediciones_0')->references(['id'])->on('metas')->restrictOnDelete();
            $t->foreign(['corte_id', 'meta_id'], 'fk_mediciones_1')->references(['id', 'meta_id'])->on('cortes')->restrictOnDelete();
            $t->foreign(['autor_id'], 'fk_mediciones_2')->references(['id'])->on('users')->restrictOnDelete();
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE mediciones ADD CONSTRAINT chk_mediciones CHECK (version > 0 AND (denominador IS NULL OR denominador > 0)
                AND estado IN ('borrador','en_revision','observado','validado'))");
        }

        Schema::create('valores', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('meta_id');
            $t->unsignedBigInteger('medicion_id');
            $t->unsignedBigInteger('variable_id');
            $t->decimal('valor', 20, 6);
            $t->unique(['medicion_id', 'variable_id'], 'uq_valores_0');
            $t->timestamps();
            $t->foreign(['meta_id'], 'fk_valores_0')->references(['id'])->on('metas')->restrictOnDelete();
            $t->foreign(['medicion_id', 'meta_id'], 'fk_valores_1')->references(['id', 'meta_id'])->on('mediciones')->restrictOnDelete();
            $t->foreign(['variable_id', 'meta_id'], 'fk_valores_2')->references(['id', 'meta_id'])->on('variables')->restrictOnDelete();
        });

        Schema::create('planes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('medicion_id');
            $t->string('municipio');
            $t->unsignedBigInteger('referente_id');
            $t->date('firmado_el')->nullable();
            $t->string('resolucion')->nullable();
            $t->date('fecha_resolucion')->nullable();
            $t->text('observaciones')->nullable();
            $t->unique(['medicion_id'], 'uq_planes_0');
            $t->unique(['id', 'medicion_id'], 'uq_planes_1');
            $t->timestamps();
            $t->foreign(['medicion_id'], 'fk_planes_0')->references(['id'])->on('mediciones')->restrictOnDelete();
            $t->foreign(['referente_id'], 'fk_planes_1')->references(['id'])->on('users')->restrictOnDelete();
        });

        Schema::create('actividades', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('medicion_id');
            $t->unsignedBigInteger('plan_id');
            $t->unsignedSmallInteger('numero');
            $t->string('nombre');
            $t->string('tipo');
            $t->string('estado', 64);
            $t->date('ejecutada_el')->nullable();
            $t->text('problema')->nullable();
            $t->text('objetivo')->nullable();
            $t->string('indicador')->nullable();
            $t->string('meta')->nullable();
            $t->text('medio')->nullable();
            $t->text('actores')->nullable();
            $t->unique(['plan_id', 'numero'], 'uq_actividades_0');
            $t->unique(['id', 'medicion_id'], 'uq_actividades_1');
            $t->timestamps();
            $t->foreign(['medicion_id'], 'fk_actividades_0')->references(['id'])->on('mediciones')->restrictOnDelete();
            $t->foreign(['plan_id', 'medicion_id'], 'fk_actividades_1')->references(['id', 'medicion_id'])->on('planes')->restrictOnDelete();
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE actividades ADD CONSTRAINT chk_actividades CHECK (numero BETWEEN 1 AND 8 AND estado IN ('pendiente','en_ejecucion','ejecutada') AND (estado <> 'ejecutada' OR ejecutada_el IS NOT NULL))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('actividades');
        Schema::dropIfExists('planes');
        Schema::dropIfExists('valores');
        Schema::dropIfExists('mediciones');
    }
};
