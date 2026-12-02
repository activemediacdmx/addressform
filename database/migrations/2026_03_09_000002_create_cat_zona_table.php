<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MÓDULO: Códigos Postales SEPOMEX
 * TABLA:  cat_zona
 *
 * Catálogo de zonas (Urbano, Rural, Semiurbano).
 * Fuente: SEPOMEX — datos maestros estáticos.
 * Carga: CodigosPostalesSeeder via LOAD DATA LOCAL INFILE
 *
 * Orden de migración: 2 de 7
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_zona', function (Blueprint $table) {
            $table->unsignedTinyInteger('id_zona')->autoIncrement()->primary();
            $table->string('d_zona', 50)->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_zona');
    }
};
