<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MÓDULO: Códigos Postales SEPOMEX
 * TABLA:  cat_ciudad
 *
 * Catálogo de ciudades por estado.
 * PK surrogate: id_ciudad (auto)
 * PK natural compuesta: (c_cve_ciudad, c_estado) — única por estado
 * Fuente: SEPOMEX — datos maestros estáticos.
 * Carga: CodigosPostalesSeeder via LOAD DATA LOCAL INFILE
 *
 * Orden de migración: 5 de 7
 * Dependencias: cat_estado
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_ciudad', function (Blueprint $table) {
            $table->unsignedMediumInteger('id_ciudad')->autoIncrement()->primary();
            $table->unsignedSmallInteger('c_cve_ciudad');
            $table->unsignedTinyInteger('c_estado');
            $table->string('d_ciudad', 100);

            $table->unique(['c_cve_ciudad', 'c_estado']);

            $table->foreign('c_estado')
                ->references('c_estado')
                ->on('cat_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_ciudad');
    }
};
