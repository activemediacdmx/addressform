<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MÓDULO: Códigos Postales SEPOMEX / AddressForm
 * TABLA:  direcciones
 *
 * Almacena las direcciones asociadas directamente a un usuario (relación 1:N).
 * Vincula los datos de captura libre (calle, números, referencias, etiqueta)
 * con el catálogo postal SEPOMEX mediante id_asentamiento -> asentamiento.id.
 *
 * Orden de migración: 7 de 7
 * Dependencias: asentamiento, usuarios (configurable en config/addressform.php)
 */
return new class extends Migration
{
    public function up(): void
    {
        $usersTable = (string) config('addressform.users_table', 'usuarios');

        Schema::create('direcciones', function (Blueprint $table) use ($usersTable) {
            $table->id();

            // ── Vínculo directo con usuario (1:N) ─────────────────────────────
            $table->unsignedBigInteger('usuario_id')->index();

            // ── Vínculo con catálogo postal SEPOMEX ───────────────────────────
            // Trae: colonia/asentamiento, tipo, zona, municipio, ciudad, estado, CP
            $table->unsignedMediumInteger('id_asentamiento');

            // ── Identificación y preferencia ──────────────────────────────────
            $table->string('etiqueta', 60)->nullable(); // Casa, Oficina, Envío, etc.
            $table->boolean('es_principal')->default(false)->index();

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

            // ── Llaves foráneas ───────────────────────────────────────────────
            $table->foreign('usuario_id')
                ->references('id')
                ->on($usersTable)
                ->cascadeOnDelete();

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
