<?php

declare(strict_types=1);

namespace AddressForm\Http\Controllers;

use AddressForm\Contracts\DireccionServiceInterface;
use AddressForm\Http\Requests\GuardarDireccionRequest;
use AddressForm\Models\Direccion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class DireccionController extends Controller
{
    public function __construct(
        private readonly DireccionServiceInterface $direccionService,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $usuarioId = (int) $request->user()->getKey();
        $direcciones = $this->direccionService->listarPorUsuario($usuarioId);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $direcciones->map(static fn (Direccion $d): array => [
                    'id' => $d->id,
                    'etiqueta' => $d->etiqueta,
                    'es_principal' => $d->es_principal,
                    'calle' => $d->calle,
                    'numero_exterior' => $d->numero_exterior,
                    'numero_interior' => $d->numero_interior,
                    'referencias' => $d->referencias,
                    'latitud' => $d->latitud,
                    'longitud' => $d->longitud,
                    'id_asentamiento' => $d->id_asentamiento,
                    'asentamiento' => $d->asentamiento?->toFormularioArray(),
                    'direccion_completa' => $d->direccion_completa,
                ])->values(),
            ]);
        }

        return view('addressform::direcciones.index', [
            'direcciones' => $direcciones,
        ]);
    }

    public function create(): View
    {
        return view('addressform::direcciones.form', [
            'direccion' => new Direccion(),
        ]);
    }

    public function store(GuardarDireccionRequest $request): RedirectResponse|JsonResponse
    {
        $usuarioId = (int) $request->user()->getKey();
        $direccion = $this->direccionService->crear($usuarioId, $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'mensaje' => 'Dirección guardada correctamente.',
                'data' => $direccion,
                'direccion_completa' => $direccion->direccion_completa,
            ], 201);
        }

        return redirect()
            ->route('addressform.direcciones.index')
            ->with('status', 'Dirección registrada correctamente.');
    }

    public function edit(Request $request, Direccion $direccion): View
    {
        $this->autorizarPropietario($request, $direccion);

        $direccion->load([
            'asentamiento.tipoAsentamiento',
            'asentamiento.municipio',
            'asentamiento.ciudad',
            'asentamiento.estado',
            'asentamiento.zona',
        ]);

        return view('addressform::direcciones.form', [
            'direccion' => $direccion,
        ]);
    }

    public function update(GuardarDireccionRequest $request, Direccion $direccion): RedirectResponse|JsonResponse
    {
        $this->autorizarPropietario($request, $direccion);

        $actualizada = $this->direccionService->actualizar($direccion, $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'mensaje' => 'Dirección actualizada correctamente.',
                'data' => $actualizada,
                'direccion_completa' => $actualizada->direccion_completa,
            ]);
        }

        return redirect()
            ->route('addressform.direcciones.index')
            ->with('status', 'Dirección actualizada correctamente.');
    }

    public function marcarPrincipal(Request $request, Direccion $direccion): RedirectResponse|JsonResponse
    {
        $this->autorizarPropietario($request, $direccion);

        $this->direccionService->marcarComoPrincipal($direccion);

        if ($request->expectsJson()) {
            return response()->json([
                'mensaje' => 'Dirección establecida como principal.',
            ]);
        }

        return redirect()
            ->route('addressform.direcciones.index')
            ->with('status', 'Dirección establecida como principal.');
    }

    public function destroy(Request $request, Direccion $direccion): RedirectResponse|JsonResponse
    {
        $this->autorizarPropietario($request, $direccion);

        $this->direccionService->eliminar($direccion);

        if ($request->expectsJson()) {
            return response()->json([
                'mensaje' => 'Dirección eliminada correctamente.',
            ]);
        }

        return redirect()
            ->route('addressform.direcciones.index')
            ->with('status', 'Dirección eliminada correctamente.');
    }

    private function autorizarPropietario(Request $request, Direccion $direccion): void
    {
        if ((int) $direccion->usuario_id !== (int) $request->user()->getKey()) {
            abort(403, 'No tienes permiso para acceder a esta dirección.');
        }
    }
}
