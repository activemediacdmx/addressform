<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MÓDULO: Códigos Postales SEPOMEX / AddressForm
 * TABLA:  direcciones
 *
 * Almacena direcciones (relación 1:N) desacopladas por entidad origen mediante
 * el par polimórfico (origen, origen_id), permitiendo vincular registros de
 * cualquier tabla o base de datos (usuarios, clientes, proveedores, etc.)
 * con el catálogo postal SEPOMEX mediante id_asentamiento -> asentamiento.id.
 *
 * Orden de migración: 7 de 7
 * Dependencias: asentamiento
 */
return new class extends Migration
{
    public function up(): void
    {
        $defaultOrigen = (string) config('addressform.default_origen', 'usuarios');

        Schema::create('direcciones', function (Blueprint $table) use ($defaultOrigen) {
            $table->id();

            // ── Vínculo polimórfico por origen (1:N multi-entidad / multi-BD) ─
            // Ejemplo: origen = 'usuarios' | 'clientes' | 'proveedores', origen_id = ID del registro
            $table->string('origen', 60)->default($defaultOrigen);
            $table->unsignedBigInteger('origen_id');

            // ── Vínculo con catálogo postal SEPOMEX ───────────────────────────
            // Trae: colonia/asentamiento, tipo, zona, municipio, ciudad, estado, CP
            $table->unsignedMediumInteger('id_asentamiento');

            // ── Identificación y preferencia ──────────────────────────────────
            $table->string('etiqueta', 60)->nullable(); // Casa, Oficina, Envío, etc.
            $table->boolean('es_principal')->default(false);

            // ── Datos de captura libre (no existen en SEPOMEX) ────────────────
            $table->string('calle', 150);
            $table->string('numero_exterior', 20);
            $table->string('numero_interior', 20)->nullable();
            $table->text('referencias')->nullable(); // Entre calles, indicaciones

            // ── Geolocalización (opcional) ────────────────────────────────────
            $table->decimal('latitud', 10, 8)->nullable();
            $table->decimal('longitud', 11, 8)->nullable();

            // ── Auditoría ─────────────────────────────────────────────────────
            $table->timestamps();

            // ── Índices compuestos (sin FK rígida para soportar múltiples tablas/BD) ─
            $table->index(['origen', 'origen_id'], 'idx_direcciones_origen');
            $table->index(['origen', 'origen_id', 'es_principal'], 'idx_direcciones_origen_principal');

            // ── Llave foránea al catálogo postal SEPOMEX ──────────────────────
            $table->foreign('id_asentamiento')
                ->references('id')
                ->on('asentamiento');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('direcciones');
    }
};
