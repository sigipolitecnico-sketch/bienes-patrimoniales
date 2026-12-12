<?php

use App\Modules\Shared\Database\Support\ProtegeBorrado;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_log', function (Blueprint $t) {
            $t->id();
            $t->string('accion', 80);
            $t->string('tabla', 64);
            $t->string('registro_id', 64)->nullable();
            $t->jsonb('antes')->nullable();
            $t->jsonb('despues')->nullable();
            $t->text('motivo')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('creado_en')->useCurrent();
            $t->index(['tabla', 'registro_id']);
            $t->index('creado_en');
        });

        ProtegeBorrado::soloAgregar('audit_log');
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
    }
};
