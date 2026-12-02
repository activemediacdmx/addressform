<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Modelo de usuarios y origen por defecto (Framedev)
    |--------------------------------------------------------------------------
    |
    | Por defecto Framedev utiliza el modelo App\Models\Usuario con el origen
    | lógico `usuarios` en la columna `direcciones.origen`. Si se instala en
    | otro proyecto Laravel estándar, basta con ajustar estos valores mediante
    | variables de entorno o publicando este archivo de configuración.
    |
    */
    'user_model' => env('ADDRESSFORM_USER_MODEL', 'App\\Models\\Usuario'),
    'default_origen' => env('ADDRESSFORM_DEFAULT_ORIGEN', 'usuarios'),

    /*
    |--------------------------------------------------------------------------
    | Mapa de orígenes polimórficos (alias en BD => Modelo Eloquent)
    |--------------------------------------------------------------------------
    |
    | Registra en Relation::morphMap() el alias corto que se almacena en la
    | columna `direcciones.origen` para cada modelo Eloquent (por ejemplo
    | `usuarios`, `clientes`, `proveedores`). Otros paquetes pueden registrar
    | sus propios orígenes llamando a AddressFormServiceProvider::registrarOrigen().
    |
    */
    'origenes' => [
        env('ADDRESSFORM_DEFAULT_ORIGEN', 'usuarios') => env('ADDRESSFORM_USER_MODEL', 'App\\Models\\Usuario'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Configuración de rutas
    |--------------------------------------------------------------------------
    */
    'routes' => [
        'enabled' => env('ADDRESSFORM_ROUTES_ENABLED', true),
        'prefix' => env('ADDRESSFORM_ROUTE_PREFIX', 'direcciones'),
        'name_prefix' => 'addressform.',
        'middleware' => [
            'web',
            'auth',
            'no-cache',
            'auditar',
            'check.session',
            'password.force',
            'password.expired',
            'session.lock',
            '2fa.check',
        ],
        'api_lookup_middleware' => ['web', 'auth'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Integración con el menú de usuario de Framedev
    |--------------------------------------------------------------------------
    */
    'user_menu' => [
        'enabled' => env('ADDRESSFORM_USER_MENU_ENABLED', true),
        'label' => 'Mis direcciones',
        'icon' => 'ki-filled ki-geolocation',
        'order' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Layout base para las vistas del paquete
    |--------------------------------------------------------------------------
    */
    'layout' => env('ADDRESSFORM_LAYOUT', 'layouts.backend.base'),

    /*
    |--------------------------------------------------------------------------
    | Ruta de archivos CSV de SEPOMEX
    |--------------------------------------------------------------------------
    |
    | Por defecto apunta al directorio database/data incluido dentro del
    | propio paquete Composer.
    |
    */
    'data_path' => env('ADDRESSFORM_DATA_PATH', dirname(__DIR__).'/database/data'),
];
