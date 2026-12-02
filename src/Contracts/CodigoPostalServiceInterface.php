<?php

declare(strict_types=1);

namespace AddressForm\Contracts;

use AddressForm\Models\Asentamiento;

interface CodigoPostalServiceInterface
{
    /**
     * Busca todos los asentamientos asociados a un código postal (5 dígitos).
     *
     * @return array{
     *     encontrado: bool,
     *     codigo_postal: string,
     *     estado: string|null,
     *     c_estado: int|null,
     *     municipio: string|null,
     *     id_mnpio: int|null,
     *     ciudad: string|null,
     *     id_ciudad: int|null,
     *     asentamientos: list<array<string, mixed>>
     * }
     */
    public function buscarPorCodigoPostal(string $codigoPostal): array;

    /**
     * Obtiene un asentamiento con todos sus catálogos precargados.
     */
    public function obtenerAsentamiento(int $idAsentamiento): ?Asentamiento;

    /**
     * Normaliza un código postal a su representación numérica de 5 dígitos.
     */
    public function normalizarCodigoPostal(string $codigoPostal): string;
}
