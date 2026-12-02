<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MÓDULO: Códigos Postales SEPOMEX
 * TABLA:  cat_estado
 *
 * Catálogo de estados de la República Mexicana.
 * Fuente: SEPOMEX — datos maestros estáticos.
 * Carga: CodigosPostalesSeeder via LOAD DATA LOCAL INFILE
 *
 * Orden de migración: 3 de 7
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_estado', function (Blueprint $table) {
            $table->unsignedTinyInteger('c_estado')->primary();
            $table->string('d_estado', 100);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_estado');
    }
};
