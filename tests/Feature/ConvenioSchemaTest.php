<?php

namespace Tests\Feature;

use Database\Seeders\ConvenioHualaneSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConvenioSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogo_y_ponderaciones(): void
    {
        $this->seed(ConvenioHualaneSeeder::class);
        $this->seed(ConvenioHualaneSeeder::class);
        $this->assertDatabaseCount('objetivos', 8);
        $this->assertDatabaseCount('metas', 57);
        foreach (DB::table('periodos')->get() as $periodo) {
            $q = DB::table('metas')->where('periodo_id', $periodo->id)->whereNotNull('peso_global');
            $this->assertSame(12, $q->count());
            $this->assertEquals(100, $q->sum('peso_global'));
            $id = DB::table('indicadores')->where('codigo', '8.2')->value('id');
            $m = $q->where('indicador_id', $id)->first();
            $this->assertEquals([1 => 100, 2 => 80, 3 => 100][$periodo->numero], $m->meta);
            $this->assertSame($periodo->numero == 1 ? 'plan_firmado' : 'actividades', $m->metodo);
        }
    }

    public function test_no_acepta_un_corte_de_otra_meta(): void
    {
        $this->seed(ConvenioHualaneSeeder::class);
        $c = DB::table('cortes')->first();
        $otra = DB::table('metas')->where('id', '<>', $c->meta_id)->value('id');
        $user = \App\Models\User::factory()->create();
        $this->expectException(QueryException::class);
        DB::table('mediciones')->insert([
            'corte_id' => $c->id, 'meta_id' => $otra, 'version' => 1,
            'autor_id' => $user->id, 'estado' => 'borrador',
        ]);
    }
}
