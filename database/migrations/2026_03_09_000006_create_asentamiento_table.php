<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MÓDULO: Códigos Postales SEPOMEX
 * TABLA:  asentamiento
 *
 * Tabla principal — 157,813 registros.
 * Contiene todos los asentamientos de México con su código postal.
 * Fuente: SEPOMEX — datos maestros estáticos.
 * Carga: CodigosPostalesSeeder via LOAD DATA LOCAL INFILE
 *
 * Orden de migración: 6 de 7
 * Dependencias: cat_tipo_asenta, cat_estado, cat_mnpio, cat_ciudad, cat_zona
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asentamiento', function (Blueprint $table) {
            $table->unsignedMediumInteger('id')->autoIncrement()->primary();
            $table->unsignedMediumInteger('d_codigo')->index();  // Código postal — índice para búsqueda frecuente
            $table->string('d_asenta', 150);
            $table->unsignedSmallInteger('c_tipo_asenta');
            $table->unsignedMediumInteger('id_mnpio');
            $table->unsignedTinyInteger('c_estado');
            $table->unsignedMediumInteger('id_ciudad')->nullable();
            $table->unsignedMediumInteger('d_CP');
            $table->unsignedMediumInteger('c_oficina');
            $table->unsignedSmallInteger('id_asenta_cpcons')->nullable();
            $table->unsignedTinyInteger('id_zona');

            // ── Llaves foráneas ───────────────────────────────────────────────
            $table->foreign('c_tipo_asenta')
                ->references('c_tipo_asenta')
                ->on('cat_tipo_asenta');

            $table->foreign('c_estado')
                ->references('c_estado')
                ->on('cat_estado');

            $table->foreign('id_mnpio')
                ->references('id_mnpio')
                ->on('cat_mnpio');

            $table->foreign('id_ciudad')
                ->references('id_ciudad')
                ->on('cat_ciudad');

            $table->foreign('id_zona')
                ->references('id_zona')
                ->on('cat_zona');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asentamiento');
    }
};
