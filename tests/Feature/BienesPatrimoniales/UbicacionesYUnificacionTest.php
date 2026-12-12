<?php

use App\Modules\BienesPatrimoniales\Models\Bien;
use App\Modules\BienesPatrimoniales\Models\BienHistorial;
use App\Modules\BienesPatrimoniales\Models\Ubicacion;
use App\Modules\Shared\Exceptions\BorradoFisicoProhibido;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('gestiona ambientes de toda la institucion con alias, edicion, y vigencia (sin talleres) mientras /bienes/ubicaciones/unificar devuelve 404', function () {
    // 1. Crear ambientes con alias
    $this->post(route('bienes.ubicaciones.store'), [
        'nombre' => 'AIP 1',
        'alias' => 'Laboratorio TIC, Aula Innovación 1',
    ])
        ->assertRedirect();

    $this->post(route('bienes.ubicaciones.store'), [
        'nombre' => 'Sala de Cómputo',
        'alias' => ['Cómputo Pabellón B'],
    ])
        ->assertRedirect();

    $aip = Ubicacion::query()->where('nombre', 'AIP 1')->firstOrFail();
    $sala = Ubicacion::query()->where('nombre', 'Sala de Cómputo')->firstOrFail();

    expect($aip->alias)->toBe(['Laboratorio TIC', 'Aula Innovación 1'])
        ->and(Schema::hasColumn('ubicaciones', 'taller_id'))->toBeFalse()
        ->and($sala->alias)->toBe(['Cómputo Pabellón B']);

    // 2. Editar ambiente y cambiar su vigencia sin borrado fisico
    $this->put(route('bienes.ubicaciones.update', $sala->id), [
        'nombre' => 'Sala de Cómputo 2',
        'alias' => 'Cómputo Pabellón B, Sala Digital',
    ])
        ->assertRedirect();

    $this->post(route('bienes.ubicaciones.vigencia', $sala->id), [
        'activo' => false,
    ])
        ->assertRedirect();

    $sala->refresh();
    expect($sala->nombre)->toBe('Sala de Cómputo 2')
        ->and($sala->alias)->toBe(['Cómputo Pabellón B', 'Sala Digital', 'Sala de Cómputo'])
        ->and($sala->activo)->toBeFalse();

    // 3. La ruta retirada /bienes/ubicaciones/unificar devuelve 404
    $this->post('/bienes/ubicaciones/unificar', [
        'ubicacion_principal_id' => $aip->id,
        'ubicaciones_duplicadas_ids' => [$sala->id],
    ])
        ->assertNotFound();

    // 4. El listado de ambientes responde
    $this->get(route('bienes.ubicaciones.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BienesPatrimoniales/Ubicaciones/Index')
            ->has('ubicaciones', 2)
        );
});

it('ya no existe el enlace de ambientes con talleres de SIGI', function () {
    $this->post('/bienes/ubicaciones/vincular-taller', ['ubicacion_ids' => [1], 'taller_id' => 1])->assertNotFound();
});

it('bloquea borrado fisico por modelo y query builder en las tablas de Bienes Patrimoniales', function () {
    $ubicacion = Ubicacion::create(['nombre' => 'Biblioteca', 'alias' => []]);
    $bien = Bien::create([
        'codigo_patrimonial' => '74645001',
        'correlativo' => '0001',
        'codigo_unico' => '746450010001',
        'descripcion' => 'Mesa de lectura',
        'estado' => 'B',
        'ubicacion_id' => $ubicacion->id,
    ]);

    expect(fn () => $ubicacion->delete())->toThrow(BorradoFisicoProhibido::class)
        ->and(fn () => $bien->delete())->toThrow(BorradoFisicoProhibido::class)
        ->and(fn () => Bien::query()->whereKey($bien->id)->delete())->toThrow(BorradoFisicoProhibido::class);
});

it('bienes_historial bloquea UPDATE en PostgreSQL por trigger de solo agregar', function () {
    $ubicacion = Ubicacion::create(['nombre' => 'Almacén Inmutable 1', 'alias' => []]);
    $bien = Bien::create([
        'codigo_patrimonial' => '74645002',
        'correlativo' => '0001',
        'codigo_unico' => '746450020001',
        'descripcion' => 'Estante metálico',
        'estado' => 'B',
        'ubicacion_id' => $ubicacion->id,
    ]);

    $historial = BienHistorial::create([
        'bien_id' => $bien->id,
        'accion' => 'creacion',
        'despues' => ['estado' => 'B'],
        'motivo' => null,
        'creado_en' => now(),
    ]);

    expect(fn () => DB::table('bienes_historial')->where('id', $historial->id)->update(['accion' => 'edicion']))
        ->toThrow(QueryException::class);
});

it('bienes_historial bloquea DELETE en PostgreSQL por trigger de solo agregar', function () {
    $ubicacion = Ubicacion::create(['nombre' => 'Almacén Inmutable 2', 'alias' => []]);
    $bien = Bien::create([
        'codigo_patrimonial' => '74645003',
        'correlativo' => '0001',
        'codigo_unico' => '746450030001',
        'descripcion' => 'Silla ergonómica',
        'estado' => 'B',
        'ubicacion_id' => $ubicacion->id,
    ]);

    $historial = BienHistorial::create([
        'bien_id' => $bien->id,
        'accion' => 'creacion',
        'despues' => ['estado' => 'B'],
        'motivo' => null,
        'creado_en' => now(),
    ]);

    expect(fn () => DB::table('bienes_historial')->where('id', $historial->id)->delete())
        ->toThrow(QueryException::class);
});

it('al renombrar un ambiente todos sus bienes muestran el nombre nuevo y el nombre anterior queda como alias', function () {
    $amb = Ubicacion::create(['nombre' => 'Aula 101', 'alias' => []]);
    $bien = Bien::create([
        'codigo_patrimonial' => '74640001',
        'correlativo' => '0001',
        'codigo_unico' => '746400010001',
        'descripcion' => 'Carpeta unipersonal',
        'estado' => 'B',
        'ubicacion_id' => $amb->id,
    ]);

    $this->put(route('bienes.ubicaciones.update', $amb->id), ['nombre' => 'Aula de Innovación 101', 'alias' => ''])
        ->assertRedirect();

    $amb->refresh();
    expect($amb->nombre)->toBe('Aula de Innovación 101')
        ->and($amb->alias)->toContain('Aula 101')
        ->and($bien->fresh()->ubicacion->nombre)->toBe('Aula de Innovación 101');
});
