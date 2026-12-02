<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MÓDULO: Códigos Postales SEPOMEX
 * TABLA:  cat_mnpio
 *
 * Catálogo de municipios por estado.
 * PK surrogate: id_mnpio (auto)
 * PK natural compuesta: (c_mnpio, c_estado) — única por estado
 * Fuente: SEPOMEX — datos maestros estáticos.
 * Carga: CodigosPostalesSeeder via LOAD DATA LOCAL INFILE
 *
 * Orden de migración: 4 de 7
 * Dependencias: cat_estado
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_mnpio', function (Blueprint $table) {
            $table->unsignedMediumInteger('id_mnpio')->autoIncrement()->primary();
            $table->unsignedSmallInteger('c_mnpio');
            $table->unsignedTinyInteger('c_estado');
            $table->string('D_mnpio', 100);

            $table->unique(['c_mnpio', 'c_estado']);

            $table->foreign('c_estado')
                ->references('c_estado')
                ->on('cat_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_mnpio');
    }
};
