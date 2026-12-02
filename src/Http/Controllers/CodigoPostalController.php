<?php

declare(strict_types=1);

namespace AddressForm\Http\Controllers;

use AddressForm\Contracts\CodigoPostalServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class CodigoPostalController extends Controller
{
    public function __construct(
        private readonly CodigoPostalServiceInterface $codigoPostalService,
    ) {}

    /**
     * Consulta los asentamientos y datos geográficos de un código postal SEPOMEX.
     */
    public function buscar(string $codigo): JsonResponse
    {
        $resultado = $this->codigoPostalService->buscarPorCodigoPostal($codigo);

        if (! $resultado['encontrado']) {
            return response()->json([
                'encontrado' => false,
                'codigo_postal' => $resultado['codigo_postal'],
                'mensaje' => 'No se encontraron asentamientos para el código postal indicado.',
                'asentamientos' => [],
            ], 404);
        }

        return response()->json($resultado);
    }
}
