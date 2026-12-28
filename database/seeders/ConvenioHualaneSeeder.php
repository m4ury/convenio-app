<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ConvenioHualaneSeeder extends Seeder
{
    public function run(): void
    {
        $rows = json_decode(file_get_contents(__DIR__.'/convenio_hualane.json'), true, 512, JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($rows) {
            $ids = [];
            foreach ($rows as [$table, $key, $row]) {
                foreach ($row as $field => $value) {
                    if (is_string($value) && str_starts_with($value, '@')) {
                        $row[$field] = $ids[substr($value, 1)] ?? throw new \LogicException($value);
                    } elseif (is_array($value)) {
                        $row[$field] = json_encode($value, JSON_THROW_ON_ERROR);
                    }
                }
                if ($table === 'establecimientos') {
                    $id = DB::table($table)->where('codigo', $row['codigo'])->value('id');
                    if ($id) {
                        $ids[$key] = $id;
                        continue;
                    }
                }
                if ($table === 'convenios' && DB::table($table)
                    ->where('establecimiento_id', $row['establecimiento_id'])
                    ->where('codigo', $row['codigo'])->exists()) {
                    return; // Una nueva ejecución conserva cambios y mediciones.
                }
                $ids[$key] = DB::table($table)->insertGetId($row + ['created_at' => now(), 'updated_at' => now()]);
            }
        });
    }
}
