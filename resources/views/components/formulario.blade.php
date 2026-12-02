@props([
    'direccion' => null,
    'mostrarEtiqueta' => true,
    'mostrarPrincipal' => true,
    'mostrarGeolocalizacion' => true,
    'lookupUrl' => null,
])

@php
    $asenta = $direccion?->asentamiento;
    $cpInicial = old('codigo_postal', $asenta?->codigo_postal ?? '');
    $idAsentaInicial = old('id_asentamiento', $direccion?->id_asentamiento ?? '');
    $urlConsulta = $lookupUrl ?? route('addressform.cp.buscar', ['codigo' => '__CP__']);
@endphp

<div
    class="grid gap-5"
    data-addressform="true"
    data-lookup-url="{{ $urlConsulta }}"
>
    {{-- Búsqueda por código postal SEPOMEX --}}
    <div class="flex items-start flex-wrap lg:flex-nowrap gap-2.5">
        <label class="kt-form-label flex items-center gap-1 max-w-56 pt-2">
            Código postal <span class="text-danger">*</span>
        </label>
        <div class="flex flex-col grow w-full gap-1.5">
            <div class="flex items-center gap-2">
                <input
                    type="text"
                    name="codigo_postal"
                    inputmode="numeric"
                    maxlength="5"
                    autocomplete="postal-code"
                    class="kt-input max-w-44"
                    placeholder="Ej. 01000"
                    value="{{ $cpInicial }}"
                    data-af-cp
                    required
                />
                <button
                    type="button"
                    class="kt-btn kt-btn-light"
                    data-af-buscar
                >
                    <i class="ki-filled ki-magnifier"></i>
                    Buscar C.P.
                </button>
            </div>
            <span class="text-xs text-secondary-foreground" data-af-mensaje>
                Escribe los 5 dígitos del código postal para autocompletar colonia, municipio, ciudad y estado.
            </span>
        </div>
    </div>

    {{-- Colonia / Asentamiento --}}
    <div class="flex items-baseline flex-wrap lg:flex-nowrap gap-2.5">
        <label class="kt-form-label flex items-center gap-1 max-w-56">
            Colonia / Asentamiento <span class="text-danger">*</span>
        </label>
        <div class="flex flex-col grow w-full">
            <select
                name="id_asentamiento"
                class="kt-select"
                data-af-asentamiento
                data-initial-value="{{ $idAsentaInicial }}"
                required
                @disabled(! filled($cpInicial) && ! filled($idAsentaInicial))
            >
                @if ($asenta)
                    <option value="{{ $asenta->id }}" data-nombre="{{ $asenta->d_asenta }}" selected>
                        {{ $asenta->d_asenta }}@if ($asenta->tipoAsentamiento) ({{ $asenta->tipoAsentamiento->d_tipo_asenta }})@endif
                    </option>
                @else
                    <option value="">Ingresa un código postal válido...</option>
                @endif
            </select>
            @error('id_asentamiento')
                <span class="text-xs text-danger mt-1">{{ $message }}</span>
            @enderror
        </div>
    </div>

    {{-- Campos autocompletados desde el directorio SEPOMEX --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="flex flex-col gap-1.5">
            <label class="kt-form-label">Estado</label>
            <input
                type="text"
                class="kt-input bg-muted/40"
                value="{{ $asenta?->estado?->d_estado ?? '' }}"
                readonly
                tabindex="-1"
                data-af-estado
            />
        </div>
        <div class="flex flex-col gap-1.5">
            <label class="kt-form-label">Municipio / Alcaldía</label>
            <input
                type="text"
                class="kt-input bg-muted/40"
                value="{{ $asenta?->municipio?->D_mnpio ?? '' }}"
                readonly
                tabindex="-1"
                data-af-municipio
            />
        </div>
        <div class="flex flex-col gap-1.5">
            <label class="kt-form-label">Ciudad</label>
            <input
                type="text"
                class="kt-input bg-muted/40"
                value="{{ $asenta?->ciudad?->d_ciudad ?? '' }}"
                readonly
                tabindex="-1"
                data-af-ciudad
            />
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="flex flex-col gap-1.5">
            <label class="kt-form-label">Tipo de asentamiento</label>
            <input
                type="text"
                class="kt-input bg-muted/40"
                value="{{ $asenta?->tipoAsentamiento?->d_tipo_asenta ?? '' }}"
                readonly
                tabindex="-1"
                data-af-tipo-asenta
            />
        </div>
        <div class="flex flex-col gap-1.5">
            <label class="kt-form-label">Zona</label>
            <input
                type="text"
                class="kt-input bg-muted/40"
                value="{{ $asenta?->zona?->d_zona ?? '' }}"
                readonly
                tabindex="-1"
                data-af-zona
            />
        </div>
    </div>

    <hr class="border-border" />

    {{-- Etiqueta y principal --}}
    @if ($mostrarEtiqueta || $mostrarPrincipal)
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
            @if ($mostrarEtiqueta)
                <div class="flex flex-col gap-1.5">
                    <label class="kt-form-label">Etiqueta (opcional)</label>
                    <input
                        type="text"
                        name="etiqueta"
                        class="kt-input"
                        maxlength="60"
                        placeholder="Ej. Casa, Oficina, Bodega"
                        value="{{ old('etiqueta', $direccion?->etiqueta ?? '') }}"
                    />
                    @error('etiqueta')
                        <span class="text-xs text-danger">{{ $message }}</span>
                    @enderror
                </div>
            @endif

            @if ($mostrarPrincipal)
                <div class="flex items-center pt-5">
                    <label class="kt-label cursor-pointer">
                        <input
                            type="checkbox"
                            name="es_principal"
                            value="1"
                            class="kt-switch kt-switch-sm"
                            @checked(old('es_principal', $direccion?->es_principal ?? false))
                        />
                        Establecer como dirección principal
                    </label>
                </div>
            @endif
        </div>
    @endif

    {{-- Datos libres de calle y números --}}
    <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
        <div class="md:col-span-6 flex flex-col gap-1.5">
            <label class="kt-form-label">
                Calle <span class="text-danger">*</span>
            </label>
            <input
                type="text"
                name="calle"
                class="kt-input"
                maxlength="150"
                placeholder="Av. Insurgentes Sur"
                value="{{ old('calle', $direccion?->calle ?? '') }}"
                data-af-calle
                required
            />
            @error('calle')
                <span class="text-xs text-danger">{{ $message }}</span>
            @enderror
        </div>

        <div class="md:col-span-3 flex flex-col gap-1.5">
            <label class="kt-form-label">
                Número exterior <span class="text-danger">*</span>
            </label>
            <input
                type="text"
                name="numero_exterior"
                class="kt-input"
                maxlength="20"
                placeholder="1234"
                value="{{ old('numero_exterior', $direccion?->numero_exterior ?? '') }}"
                data-af-num-ext
                required
            />
            @error('numero_exterior')
                <span class="text-xs text-danger">{{ $message }}</span>
            @enderror
        </div>

        <div class="md:col-span-3 flex flex-col gap-1.5">
            <label class="kt-form-label">Número interior</label>
            <input
                type="text"
                name="numero_interior"
                class="kt-input"
                maxlength="20"
                placeholder="Depto. 4B"
                value="{{ old('numero_interior', $direccion?->numero_interior ?? '') }}"
                data-af-num-int
            />
            @error('numero_interior')
                <span class="text-xs text-danger">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="flex flex-col gap-1.5">
        <label class="kt-form-label">Referencias (opcional)</label>
        <textarea
            name="referencias"
            rows="2"
            class="kt-textarea"
            maxlength="1000"
            placeholder="Entre calles, color de fachada, indicaciones de acceso..."
        >{{ old('referencias', $direccion?->referencias ?? '') }}</textarea>
        @error('referencias')
            <span class="text-xs text-danger">{{ $message }}</span>
        @enderror
    </div>

    @if ($mostrarGeolocalizacion)
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="flex flex-col gap-1.5">
                <label class="kt-form-label">Latitud (opcional)</label>
                <input
                    type="text"
                    name="latitud"
                    class="kt-input"
                    placeholder="19.34670000"
                    value="{{ old('latitud', $direccion?->latitud ?? '') }}"
                />
                @error('latitud')
                    <span class="text-xs text-danger">{{ $message }}</span>
                @enderror
            </div>
            <div class="flex flex-col gap-1.5">
                <label class="kt-form-label">Longitud (opcional)</label>
                <input
                    type="text"
                    name="longitud"
                    class="kt-input"
                    placeholder="-99.18950000"
                    value="{{ old('longitud', $direccion?->longitud ?? '') }}"
                />
                @error('longitud')
                    <span class="text-xs text-danger">{{ $message }}</span>
                @enderror
            </div>
        </div>
    @endif

    {{-- Vista previa de dirección formada --}}
    <div class="rounded-lg border border-border bg-muted/30 p-4">
        <div class="text-xs font-medium uppercase tracking-wide text-secondary-foreground mb-1">
            Vista previa de la dirección
        </div>
        <div class="text-sm font-medium text-mono" data-af-preview>
            {{ $direccion?->exists ? $direccion->direccion_completa : 'Completa el código postal y los datos de calle para previsualizar la dirección.' }}
        </div>
    </div>
</div>
