<?php

declare(strict_types=1);

namespace AddressForm\Contracts;

use AddressForm\Models\Direccion;
use Illuminate\Database\Eloquent\Collection;

interface DireccionServiceInterface
{
    /**
     * Lista todas las direcciones asociadas a un par (`origen`, `origen_id`)
     * con sus catálogos precargados, ordenando primero la dirección principal.
     *
     * @return Collection<int, Direccion>
     */
    public function listarPorOrigen(string $origen, int $origenId): Collection;

    /**
     * Atajo para listar direcciones del origen por defecto de usuarios.
     *
     * @return Collection<int, Direccion>
     */
    public function listarPorUsuario(int $usuarioId): Collection;

    /**
     * Crea una nueva dirección asociada a (`origen`, `origen_id`).
     * Si es la primera dirección de ese propietario o se marca como principal,
     * garantiza unicidad de `es_principal` dentro del par (`origen`, `origen_id`).
     *
     * @param  array<string, mixed>  $datos
     */
    public function crearParaOrigen(string $origen, int $origenId, array $datos): Direccion;

    /**
     * Atajo para crear una dirección en el origen por defecto de usuarios.
     *
     * @param  array<string, mixed>  $datos
     */
    public function crear(int $usuarioId, array $datos): Direccion;

    /**
     * Actualiza una dirección existente manteniendo la consistencia de `es_principal`
     * dentro de su propio (`origen`, `origen_id`).
     *
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Direccion $direccion, array $datos): Direccion;

    /**
     * Marca una dirección como principal dentro de su (`origen`, `origen_id`)
     * y desmarca las demás del mismo propietario.
     */
    public function marcarComoPrincipal(Direccion $direccion): Direccion;

    /**
     * Elimina una dirección. Si era la principal, promueve la más reciente
     * restante dentro del mismo (`origen`, `origen_id`).
     */
    public function eliminar(Direccion $direccion): void;
}
