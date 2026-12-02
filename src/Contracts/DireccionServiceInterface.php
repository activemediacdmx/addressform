<?php

declare(strict_types=1);

namespace AddressForm\Contracts;

use AddressForm\Models\Direccion;
use Illuminate\Database\Eloquent\Collection;

interface DireccionServiceInterface
{
    /**
     * Lista todas las direcciones de un usuario con sus catálogos precargados,
     * ordenando primero la dirección principal.
     *
     * @return Collection<int, Direccion>
     */
    public function listarPorUsuario(int $usuarioId): Collection;

    /**
     * Crea una nueva dirección asociada al usuario.
     * Si es la primera dirección del usuario o se marca como principal,
     * garantiza unicidad de `es_principal` por usuario.
     *
     * @param  array<string, mixed>  $datos
     */
    public function crear(int $usuarioId, array $datos): Direccion;

    /**
     * Actualiza una dirección existente manteniendo la consistencia de `es_principal`.
     *
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Direccion $direccion, array $datos): Direccion;

    /**
     * Marca una dirección como principal del usuario y desmarca las demás.
     */
    public function marcarComoPrincipal(Direccion $direccion): Direccion;

    /**
     * Elimina una dirección. Si era la principal, promueve la más reciente restante.
     */
    public function eliminar(Direccion $direccion): void;
}
