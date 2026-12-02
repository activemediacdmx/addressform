<?php

declare(strict_types=1);

namespace AddressForm\Services;

use AddressForm\Contracts\DireccionServiceInterface;
use AddressForm\Models\Direccion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DireccionService implements DireccionServiceInterface
{
    public function listarPorOrigen(string $origen, int $origenId): Collection
    {
        $origenNormalizado = $this->normalizarOrigen($origen);

        return Direccion::query()
            ->deOrigen($origenNormalizado, $origenId)
            ->conCatalogos()
            ->orderByDesc('es_principal')
            ->orderByDesc('updated_at')
            ->get();
    }

    public function listarPorUsuario(int $usuarioId): Collection
    {
        return $this->listarPorOrigen(Direccion::origenPorDefecto(), $usuarioId);
    }

    public function crearParaOrigen(string $origen, int $origenId, array $datos): Direccion
    {
        $origenNormalizado = $this->normalizarOrigen($origen);

        return DB::transaction(function () use ($origenNormalizado, $origenId, $datos): Direccion {
            $tieneOtras = Direccion::query()
                ->deOrigen($origenNormalizado, $origenId)
                ->exists();

            $esPrincipal = ! $tieneOtras || (bool) ($datos['es_principal'] ?? false);

            if ($esPrincipal) {
                Direccion::query()
                    ->deOrigen($origenNormalizado, $origenId)
                    ->where('es_principal', true)
                    ->update(['es_principal' => false]);
            }

            $direccion = Direccion::query()->create([
                'origen' => $origenNormalizado,
                'origen_id' => $origenId,
                'id_asentamiento' => (int) $datos['id_asentamiento'],
                'etiqueta' => $datos['etiqueta'] ?? null,
                'es_principal' => $esPrincipal,
                'calle' => (string) $datos['calle'],
                'numero_exterior' => (string) $datos['numero_exterior'],
                'numero_interior' => $datos['numero_interior'] ?? null,
                'referencias' => $datos['referencias'] ?? null,
                'latitud' => $datos['latitud'] ?? null,
                'longitud' => $datos['longitud'] ?? null,
            ]);

            return $direccion->load([
                'asentamiento.tipoAsentamiento',
                'asentamiento.municipio',
                'asentamiento.ciudad',
                'asentamiento.estado',
                'asentamiento.zona',
            ]);
        });
    }

    public function crear(int $usuarioId, array $datos): Direccion
    {
        return $this->crearParaOrigen(Direccion::origenPorDefecto(), $usuarioId, $datos);
    }

    public function actualizar(Direccion $direccion, array $datos): Direccion
    {
        return DB::transaction(function () use ($direccion, $datos): Direccion {
            $esPrincipal = array_key_exists('es_principal', $datos)
                ? (bool) $datos['es_principal']
                : $direccion->es_principal;

            if ($esPrincipal) {
                Direccion::query()
                    ->deOrigen($direccion->origen, (int) $direccion->origen_id)
                    ->whereKeyNot($direccion->getKey())
                    ->where('es_principal', true)
                    ->update(['es_principal' => false]);
            }

            $direccion->fill([
                'id_asentamiento' => (int) ($datos['id_asentamiento'] ?? $direccion->id_asentamiento),
                'etiqueta' => array_key_exists('etiqueta', $datos) ? $datos['etiqueta'] : $direccion->etiqueta,
                'es_principal' => $esPrincipal,
                'calle' => (string) ($datos['calle'] ?? $direccion->calle),
                'numero_exterior' => (string) ($datos['numero_exterior'] ?? $direccion->numero_exterior),
                'numero_interior' => array_key_exists('numero_interior', $datos) ? $datos['numero_interior'] : $direccion->numero_interior,
                'referencias' => array_key_exists('referencias', $datos) ? $datos['referencias'] : $direccion->referencias,
                'latitud' => array_key_exists('latitud', $datos) ? $datos['latitud'] : $direccion->latitud,
                'longitud' => array_key_exists('longitud', $datos) ? $datos['longitud'] : $direccion->longitud,
            ]);

            $direccion->save();

            return $direccion->fresh([
                'asentamiento.tipoAsentamiento',
                'asentamiento.municipio',
                'asentamiento.ciudad',
                'asentamiento.estado',
                'asentamiento.zona',
            ]) ?? $direccion;
        });
    }

    public function marcarComoPrincipal(Direccion $direccion): Direccion
    {
        return DB::transaction(function () use ($direccion): Direccion {
            Direccion::query()
                ->deOrigen($direccion->origen, (int) $direccion->origen_id)
                ->whereKeyNot($direccion->getKey())
                ->where('es_principal', true)
                ->update(['es_principal' => false]);

            $direccion->es_principal = true;
            $direccion->save();

            return $direccion;
        });
    }

    public function eliminar(Direccion $direccion): void
    {
        DB::transaction(function () use ($direccion): void {
            $eraPrincipal = $direccion->es_principal;
            $origen = $direccion->origen;
            $origenId = (int) $direccion->origen_id;

            $direccion->delete();

            if ($eraPrincipal) {
                $siguiente = Direccion::query()
                    ->deOrigen($origen, $origenId)
                    ->orderByDesc('updated_at')
                    ->first();

                if ($siguiente !== null) {
                    $siguiente->es_principal = true;
                    $siguiente->save();
                }
            }
        });
    }

    private function normalizarOrigen(string $origen): string
    {
        $limpio = trim($origen);

        if ($limpio === '') {
            throw new InvalidArgumentException('El origen de la dirección no puede estar vacío.');
        }

        return $limpio;
    }
}
