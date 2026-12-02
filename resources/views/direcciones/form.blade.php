@extends(config('addressform.layout', 'layouts.backend.base'))

@section('content')
    <div class="kt-container-fixed">
        <div class="flex flex-wrap items-center lg:items-end justify-between gap-5 pb-7.5">
            <div class="flex flex-col justify-center gap-2">
                <h1 class="text-xl font-medium leading-none text-mono">
                    {{ $direccion->exists ? 'Editar dirección' : 'Nueva dirección' }}
                </h1>
                <div class="flex items-center gap-2 text-sm font-normal text-secondary-foreground">
                    Busca por código postal para autocompletar los datos del directorio SEPOMEX
                </div>
            </div>
            <div class="flex items-center gap-2.5">
                <a class="kt-btn kt-btn-light" href="{{ route('addressform.direcciones.index') }}">
                    Volver a mis direcciones
                </a>
            </div>
        </div>
    </div>

    @include('addressform::partials.mensajes')

    <form
        action="{{ $direccion->exists ? route('addressform.direcciones.update', $direccion) : route('addressform.direcciones.store') }}"
        method="POST"
    >
        @csrf
        @if ($direccion->exists)
            @method('PUT')
        @endif

        <div class="kt-container-fixed">
            <div class="kt-card min-w-full">
                <div class="kt-card-header">
                    <h3 class="kt-card-title">Datos de la dirección</h3>
                </div>
                <div class="kt-card-content lg:py-7.5 py-5">
                    <x-addressform::formulario :direccion="$direccion" />
                </div>
                <div class="kt-card-footer justify-end gap-2.5">
                    <a class="kt-btn kt-btn-light" href="{{ route('addressform.direcciones.index') }}">
                        Cancelar
                    </a>
                    <button type="submit" class="kt-btn kt-btn-primary">
                        {{ $direccion->exists ? 'Actualizar dirección' : 'Guardar dirección' }}
                    </button>
                </div>
            </div>
        </div>
    </form>

    @push('scripts')
        @if (is_file(public_path('vendor/addressform/js/addressform.js')))
            <script src="{{ asset('vendor/addressform/js/addressform.js') }}"></script>
        @else
            <script>{!! file_get_contents(dirname(__DIR__, 2).'/js/addressform.js') !!}</script>
        @endif
    @endpush
@endsection
