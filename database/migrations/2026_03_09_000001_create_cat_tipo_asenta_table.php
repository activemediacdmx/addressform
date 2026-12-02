<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MÓDULO: Códigos Postales SEPOMEX
 * TABLA:  cat_tipo_asenta
 *
 * Catálogo de tipos de asentamiento.
 * Fuente: SEPOMEX — datos maestros estáticos.
 * Carga: CodigosPostalesSeeder via LOAD DATA LOCAL INFILE
 *
 * Orden de migración: 1 de 7
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_tipo_asenta', function (Blueprint $table) {
            $table->unsignedSmallInteger('c_tipo_asenta')->primary();
            $table->string('d_tipo_asenta', 100);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_tipo_asenta');
    }
};
