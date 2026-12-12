<?php

use App\Modules\BienesPatrimoniales\Models\Ubicacion;
use App\Modules\Shared\Exceptions\BorradoFisicoProhibido;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->ubicacion = Ubicacion::create(['nombre' => 'Ambiente de prueba', 'alias' => []]);
});

it('bloquea delete() en el modelo', function () {
    expect(fn () => $this->ubicacion->delete())->toThrow(BorradoFisicoProhibido::class);
});

it('bloquea forceDelete() en el modelo', function () {
    expect(fn () => $this->ubicacion->forceDelete())->toThrow(BorradoFisicoProhibido::class);
});

it('bloquea destroy() y delete por query builder', function () {
    expect(fn () => Ubicacion::destroy($this->ubicacion->id))->toThrow(BorradoFisicoProhibido::class);
    expect(fn () => Ubicacion::query()->where('id', $this->ubicacion->id)->delete())->toThrow(BorradoFisicoProhibido::class);
});

it('bloquea DELETE directo a nivel de base de datos por trigger', function () {
    expect(fn () => DB::table('ubicaciones')->where('id', $this->ubicacion->id)->delete())->toThrow(QueryException::class);
});

it('bloquea TRUNCATE a nivel de base de datos por trigger', function () {
    expect(fn () => DB::statement('TRUNCATE ubicaciones CASCADE'))->toThrow(QueryException::class);
});

it('audit_log bloquea UPDATE por trigger de solo agregar', function () {
    $id = DB::table('audit_log')->insertGetId(['accion' => 'crear', 'tabla' => 'ubicaciones']);
    expect(fn () => DB::table('audit_log')->where('id', $id)->update(['accion' => 'x']))->toThrow(QueryException::class);
});

it('audit_log bloquea DELETE por trigger de solo agregar', function () {
    $id = DB::table('audit_log')->insertGetId(['accion' => 'crear', 'tabla' => 'ubicaciones']);
    expect(fn () => DB::table('audit_log')->where('id', $id)->delete())->toThrow(QueryException::class);
});

it('registra auditoria al crear', function () {
    expect(DB::table('audit_log')->where('tabla', 'ubicaciones')->where('accion', 'crear')->exists())->toBeTrue();
});

it('permite registrar historial de bienes sin motivo obligatorio y sin usuario (sistema local sin login)', function () {
    $bienId = DB::table('bienes')->insertGetId([
        'codigo_patrimonial' => '74089500',
        'correlativo' => '0001',
        'codigo_unico' => '740895000001',
        'descripcion' => 'Mesa de trabajo',
        'estado' => 'B',
        'ubicacion_id' => $this->ubicacion->id,
        'en_baja' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $historialId = DB::table('bienes_historial')->insertGetId([
        'bien_id' => $bienId,
        'accion' => 'reactivacion',
        'motivo' => null,
    ]);

    expect($historialId)->toBeGreaterThan(0);
});

it('no tiene tablas de usuarios, roles, talleres ni anios escolares de SIGI', function () {
    foreach (['usuarios', 'roles', 'permissions', 'talleres', 'anios_escolares', 'respaldos_bd'] as $tabla) {
        expect(Schema::hasTable($tabla))->toBeFalse("No debe existir la tabla {$tabla}");
    }
});
