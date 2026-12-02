@extends(config('addressform.layout', 'layouts.backend.base'))

@section('content')
    <div class="kt-container-fixed">
        <div class="flex flex-wrap items-center lg:items-end justify-between gap-5 pb-7.5">
            <div class="flex flex-col justify-center gap-2">
                <h1 class="text-xl font-medium leading-none text-mono">
                    Mis direcciones
                </h1>
                <div class="flex items-center gap-2 text-sm font-normal text-secondary-foreground">
                    Gestiona tus direcciones registradas con autocompletado por código postal SEPOMEX
                </div>
            </div>
            <div class="flex items-center gap-2.5">
                <a class="kt-btn kt-btn-primary" href="{{ route('addressform.direcciones.create') }}">
                    <i class="ki-filled ki-plus"></i>
                    Nueva dirección
                </a>
            </div>
        </div>
    </div>

    @include('addressform::partials.mensajes')

    <div class="kt-container-fixed">
        @if ($direcciones->isEmpty())
            <div class="kt-card">
                <div class="kt-card-content py-10 text-center flex flex-col items-center gap-3">
                    <i class="ki-filled ki-geolocation text-3xl text-secondary-foreground"></i>
                    <div class="text-base font-medium text-mono">Aún no tienes direcciones registradas</div>
                    <p class="text-sm text-secondary-foreground max-w-md">
                        Agrega tu primera dirección buscando por código postal para llenar automáticamente colonia, municipio, ciudad y estado.
                    </p>
                    <a class="kt-btn kt-btn-primary mt-2" href="{{ route('addressform.direcciones.create') }}">
                        Agregar dirección
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach ($direcciones as $direccion)
                    <div class="kt-card flex flex-col justify-between">
                        <div class="kt-card-header gap-2">
                            <div class="flex items-center gap-2">
                                <h3 class="kt-card-title">
                                    {{ $direccion->etiqueta ?: 'Dirección #'.$direccion->id }}
                                </h3>
                                @if ($direccion->es_principal)
                                    <span class="kt-badge kt-badge-sm kt-badge-primary">Principal</span>
                                @endif
                            </div>
                            <span class="text-xs text-secondary-foreground">
                                C.P. {{ $direccion->asentamiento?->codigo_postal }}
                            </span>
                        </div>

                        <div class="kt-card-content py-5 flex flex-col gap-2">
                            <p class="text-sm text-mono leading-relaxed">
                                {{ $direccion->direccion_completa }}
                            </p>
                            @if (filled($direccion->referencias))
                                <p class="text-xs text-secondary-foreground">
                                    <strong>Referencias:</strong> {{ $direccion->referencias }}
                                </p>
                            @endif
                            @if ($direccion->asentamiento?->zona)
                                <div class="text-xs text-secondary-foreground">
                                    Zona: {{ $direccion->asentamiento->zona->d_zona }}
                                </div>
                            @endif
                        </div>

                        <div class="kt-card-footer flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <a class="kt-btn kt-btn-sm kt-btn-light" href="{{ route('addressform.direcciones.edit', $direccion) }}">
                                    Editar
                                </a>
                                @if (! $direccion->es_principal)
                                    <form method="POST" action="{{ route('addressform.direcciones.principal', $direccion) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="kt-btn kt-btn-sm kt-btn-light">
                                            Marcar principal
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <form
                                method="POST"
                                action="{{ route('addressform.direcciones.destroy', $direccion) }}"
                                onsubmit="return confirm('¿Deseas eliminar esta dirección?');"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="kt-btn kt-btn-sm kt-btn-danger">
                                    Eliminar
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
