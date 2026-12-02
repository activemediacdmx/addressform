<?php

declare(strict_types=1);

namespace AddressForm\Services;

use AddressForm\Contracts\CodigoPostalServiceInterface;
use AddressForm\Models\Asentamiento;

class CodigoPostalService implements CodigoPostalServiceInterface
{
    public function normalizarCodigoPostal(string $codigoPostal): string
    {
        $soloDigitos = preg_replace('/\D+/', '', $codigoPostal) ?? '';

        if ($soloDigitos === '') {
            return '';
        }

        return str_pad(substr($soloDigitos, 0, 5), 5, '0', STR_PAD_LEFT);
    }

    public function buscarPorCodigoPostal(string $codigoPostal): array
    {
        $cpFormateado = $this->normalizarCodigoPostal($codigoPostal);

        if ($cpFormateado === '' || strlen($cpFormateado) !== 5) {
            return $this->respuestaVacia($cpFormateado);
        }

        $asentamientos = Asentamiento::query()
            ->porCodigoPostal($cpFormateado)
            ->with(['tipoAsentamiento', 'municipio', 'ciudad', 'estado', 'zona'])
            ->orderBy('d_asenta')
            ->get();

        if ($asentamientos->isEmpty()) {
            return $this->respuestaVacia($cpFormateado);
        }

        /** @var Asentamiento $primero */
        $primero = $asentamientos->first();

        return [
            'encontrado' => true,
            'codigo_postal' => $primero->codigo_postal,
            'estado' => $primero->estado?->d_estado,
            'c_estado' => $primero->c_estado,
            'municipio' => $primero->municipio?->D_mnpio,
            'id_mnpio' => $primero->id_mnpio,
            'ciudad' => $primero->ciudad?->d_ciudad,
            'id_ciudad' => $primero->id_ciudad,
            'asentamientos' => $asentamientos
                ->map(static fn (Asentamiento $item): array => $item->toFormularioArray())
                ->values()
                ->all(),
        ];
    }

    public function obtenerAsentamiento(int $idAsentamiento): ?Asentamiento
    {
        return Asentamiento::query()
            ->with(['tipoAsentamiento', 'municipio', 'ciudad', 'estado', 'zona'])
            ->find($idAsentamiento);
    }

    /**
     * @return array{
     *     encontrado: bool,
     *     codigo_postal: string,
     *     estado: null,
     *     c_estado: null,
     *     municipio: null,
     *     id_mnpio: null,
     *     ciudad: null,
     *     id_ciudad: null,
     *     asentamientos: list<array<string, mixed>>
     * }
     */
    private function respuestaVacia(string $cpFormateado): array
    {
        return [
            'encontrado' => false,
            'codigo_postal' => $cpFormateado,
            'estado' => null,
            'c_estado' => null,
            'municipio' => null,
            'id_mnpio' => null,
            'ciudad' => null,
            'id_ciudad' => null,
            'asentamientos' => [],
        ];
    }
}
