<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evidencias', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('corte_id');
            $t->unsignedBigInteger('medicion_id');
            $t->unsignedBigInteger('requisito_id');
            $t->unsignedBigInteger('actividad_id')->nullable();
            $t->unsignedBigInteger('cargado_por_id');
            $t->string('disco', 64);
            $t->string('ruta');
            $t->string('nombre');
            $t->string('mime');
            $t->unsignedBigInteger('bytes');
            $t->string('sha256', 64);
            $t->string('referencia')->nullable();
            $t->date('fecha_documento')->nullable();
            $t->date('entregado_el')->nullable();
            $t->unique(['disco', 'ruta'], 'uq_evidencias_0');
            $t->unique(['id', 'medicion_id'], 'uq_evidencias_1');
            $t->timestamps();
            $t->foreign(['corte_id'], 'fk_evidencias_0')->references(['id'])->on('cortes')->restrictOnDelete();
            $t->foreign(['medicion_id', 'corte_id'], 'fk_evidencias_1')->references(['id', 'corte_id'])->on('mediciones')->restrictOnDelete();
            $t->foreign(['requisito_id', 'corte_id'], 'fk_evidencias_2')->references(['id', 'corte_id'])->on('requisitos')->restrictOnDelete();
            $t->foreign(['actividad_id', 'medicion_id'], 'fk_evidencias_3')->references(['id', 'medicion_id'])->on('actividades')->restrictOnDelete();
            $t->foreign(['cargado_por_id'], 'fk_evidencias_4')->references(['id'])->on('users')->restrictOnDelete();
        });

        Schema::create('revisiones', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('medicion_id');
            $t->unsignedBigInteger('evidencia_id')->nullable();
            $t->unsignedBigInteger('revisor_id');
            $t->string('decision');
            $t->text('comentario')->nullable();
            $t->dateTime('revisado_at');
            $t->index(['medicion_id', 'revisado_at']);
            $t->timestamps();
            $t->foreign(['medicion_id'], 'fk_revisiones_0')->references(['id'])->on('mediciones')->restrictOnDelete();
            $t->foreign(['evidencia_id', 'medicion_id'], 'fk_revisiones_1')->references(['id', 'medicion_id'])->on('evidencias')->restrictOnDelete();
            $t->foreign(['revisor_id'], 'fk_revisiones_2')->references(['id'])->on('users')->restrictOnDelete();
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE revisiones ADD CONSTRAINT chk_revisiones CHECK (decision IN ('validado','observado') AND (decision <> 'observado' OR (comentario IS NOT NULL AND LENGTH(TRIM(comentario)) > 0)))");
        }

        Schema::create('eventos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('convenio_id');
            $t->unsignedBigInteger('actor_id');
            $t->string('accion');
            $t->string('entidad');
            $t->unsignedBigInteger('registro_id');
            $t->json('detalle')->nullable();
            $t->index(['convenio_id', 'entidad', 'registro_id']);
            $t->timestamps();
            $t->foreign(['convenio_id'], 'fk_eventos_0')->references(['id'])->on('convenios')->restrictOnDelete();
            $t->foreign(['actor_id'], 'fk_eventos_1')->references(['id'])->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos');
        Schema::dropIfExists('revisiones');
        Schema::dropIfExists('evidencias');
    }
};
