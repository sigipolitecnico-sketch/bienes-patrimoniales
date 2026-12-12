<?php

use App\Modules\Shared\Database\Support\ProtegeBorrado;
use App\Modules\Shared\Database\Support\Restricciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Esquema completo de Bienes Patrimoniales (formato SBN de 14 campos), sin vínculos con SIGI:
 * sin usuarios, talleres ni años escolares. El inventario es acumulativo (no depende de ningún año).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        Schema::create('ubicaciones', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 100)->unique();
            $t->jsonb('alias')->default('[]'); // nombres equivalentes para búsquedas e importación Excel sin trabas
            $t->foreignId('unificada_en_id')->nullable()->constrained('ubicaciones')->restrictOnDelete();
            $t->boolean('activo')->default(true);
            $t->auditoria();
        });
        ProtegeBorrado::en('ubicaciones');
        DB::statement('CREATE INDEX "idx_ubicaciones_trgm_nombre" ON "ubicaciones" USING gin (LOWER("nombre") gin_trgm_ops)');

        Schema::create('bienes', function (Blueprint $t) {
            $t->id();
            $t->string('codigo_patrimonial', 30);         // 8 dígitos SBN (familia / tipo de bien)
            $t->string('correlativo', 15);                // 4 dígitos (unidad dentro de la familia)
            $t->string('codigo_unico', 30)->unique();     // 12 dígitos: valor impreso en el Code 128
            $t->string('codigo_margesi', 60)->nullable(); // código UGEL opcional (único si se llena)
            $t->text('descripcion');
            $t->string('marca', 100)->nullable();
            $t->string('modelo', 100)->nullable();
            $t->string('color', 60)->nullable();
            $t->string('serie', 100)->nullable();
            $t->string('estado', 10)->default('B');       // N | B | R | M | X | Y
            $t->date('fecha_registro')->nullable();
            $t->foreignId('ubicacion_id')->constrained('ubicaciones')->restrictOnDelete();
            $t->boolean('en_baja')->default(false);
            $t->string('doc_baja', 120)->nullable();
            $t->date('fecha_baja')->nullable();
            $t->text('motivo_baja')->nullable();
            $t->auditoria();
            $t->index('estado');
            $t->index('ubicacion_id');
            $t->index('en_baja');
            $t->index('codigo_patrimonial', 'idx_bienes_codigo_patrimonial');
        });
        Restricciones::check('bienes', 'codigo_patrimonial_8dig', "codigo_patrimonial ~ '^[0-9]{8}$'");
        Restricciones::check('bienes', 'correlativo_4dig', "correlativo ~ '^[0-9]{4}$'");
        Restricciones::check('bienes', 'estado', "estado IN ('N','B','R','M','X','Y')");
        Restricciones::check(
            'bienes',
            'baja_bloque_completo',
            '(en_baja = false AND doc_baja IS NULL AND fecha_baja IS NULL AND motivo_baja IS NULL) '
            .'OR (en_baja = true AND doc_baja IS NOT NULL AND length(btrim(doc_baja)) > 0 AND fecha_baja IS NOT NULL '
            ."AND motivo_baja IS NOT NULL AND motivo_baja IN ('E','O','M','R','C','P','H','B','X','Y','Z','D','V','F','S','W'))",
        );
        ProtegeBorrado::en('bienes');
        foreach ([
            'CREATE UNIQUE INDEX "uq_bienes_patrimonial_correlativo" ON "bienes" ("codigo_patrimonial", "correlativo")',
            'CREATE UNIQUE INDEX "uq_bienes_codigo_margesi" ON "bienes" (LOWER("codigo_margesi")) WHERE "codigo_margesi" IS NOT NULL',
            'CREATE INDEX "idx_bienes_lower_codigo_unico" ON "bienes" (LOWER("codigo_unico"))',
            'CREATE INDEX "idx_bienes_lower_codigo_patrimonial" ON "bienes" (LOWER("codigo_patrimonial"))',
            'CREATE INDEX "idx_bienes_lower_correlativo" ON "bienes" (LOWER("correlativo"))',
            'CREATE INDEX "idx_bienes_trgm_codigo_unico" ON "bienes" USING gin (LOWER("codigo_unico") gin_trgm_ops)',
            'CREATE INDEX "idx_bienes_trgm_codigo_patrimonial" ON "bienes" USING gin (LOWER("codigo_patrimonial") gin_trgm_ops)',
            'CREATE INDEX "idx_bienes_trgm_descripcion" ON "bienes" USING gin (LOWER("descripcion") gin_trgm_ops)',
            'CREATE INDEX "idx_bienes_trgm_marca" ON "bienes" USING gin (LOWER("marca") gin_trgm_ops)',
            'CREATE INDEX "idx_bienes_trgm_modelo" ON "bienes" USING gin (LOWER("modelo") gin_trgm_ops)',
            'CREATE INDEX "idx_bienes_trgm_serie" ON "bienes" USING gin (LOWER("serie") gin_trgm_ops)',
            'CREATE INDEX "idx_bienes_trgm_margesi" ON "bienes" USING gin ("codigo_margesi" gin_trgm_ops)',
        ] as $sql) {
            DB::statement($sql);
        }

        // Todo cambio queda en historial (solo agregar; nada se elimina ni se modifica).
        Schema::create('bienes_historial', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bien_id')->constrained('bienes')->restrictOnDelete();
            $t->string('accion', 20);
            $t->jsonb('antes')->nullable();
            $t->jsonb('despues')->nullable();
            $t->text('motivo')->nullable(); // 100 % opcional
            $t->timestamp('creado_en')->useCurrent();
            $t->index(['bien_id', 'creado_en']);
        });
        Restricciones::check('bienes_historial', 'accion', "accion IN ('creacion','edicion','cambio_estado','cambio_ubicacion','baja','reactivacion','importacion')");
        ProtegeBorrado::soloAgregar('bienes_historial');

        // Inventarios acumulativos: no dependen de ningún año; se identifican por nombre y fecha.
        Schema::create('sesiones_inventario', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ubicacion_id')->nullable()->constrained('ubicaciones')->restrictOnDelete(); // null = general
            $t->string('nombre', 150);
            $t->string('estado', 10)->default('abierta'); // abierta | cerrada
            $t->timestamp('iniciada_en');
            $t->timestamp('cerrada_en')->nullable();
            $t->text('observacion')->nullable();
            $t->auditoria();
            $t->index(['estado', 'iniciada_en']);
        });
        Restricciones::check('sesiones_inventario', 'estado', "estado IN ('abierta','cerrada')");
        ProtegeBorrado::en('sesiones_inventario');
        DB::statement('CREATE INDEX "idx_sesiones_inv_trgm_nombre" ON "sesiones_inventario" USING gin (LOWER("nombre") gin_trgm_ops)');

        Schema::create('sesion_inventario_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sesion_id')->constrained('sesiones_inventario')->restrictOnDelete();
            $t->foreignId('bien_id')->nullable()->constrained('bienes')->restrictOnDelete();
            $t->string('codigo_leido', 60);
            $t->string('resultado', 14); // encontrado | faltante | no_registrado | desubicado
            $t->foreignId('ubicacion_esperada_id')->nullable()->constrained('ubicaciones')->restrictOnDelete();
            $t->string('estado_bien', 10)->nullable(); // foto del estado al escanear / cerrar
            $t->boolean('en_baja')->nullable();
            $t->timestamp('escaneado_en')->nullable();
            $t->timestamps();
            $t->unique(['sesion_id', 'codigo_leido']);
        });
        Restricciones::check('sesion_inventario_items', 'resultado', "resultado IN ('encontrado','faltante','no_registrado','desubicado')");
        Restricciones::check('sesion_inventario_items', 'bien_coherente', "(resultado = 'no_registrado') = (bien_id IS NULL)");
        ProtegeBorrado::en('sesion_inventario_items');
    }

    public function down(): void
    {
        Schema::dropIfExists('sesion_inventario_items');
        Schema::dropIfExists('sesiones_inventario');
        Schema::dropIfExists('bienes_historial');
        Schema::dropIfExists('bienes');
        Schema::dropIfExists('ubicaciones');
    }
};
