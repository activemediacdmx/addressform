<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Modelo y tabla de usuarios del marco (Framedev)
    |--------------------------------------------------------------------------
    |
    | Por defecto Framedev utiliza el modelo App\Models\Usuario y la tabla
    | `usuarios`. Si se instala en otro proyecto Laravel estándar, basta
    | con ajustar estos valores mediante variables de entorno o publicando
    | este archivo de configuración.
    |
    */
    'user_model' => env('ADDRESSFORM_USER_MODEL', 'App\\Models\\Usuario'),
    'users_table' => env('ADDRESSFORM_USERS_TABLE', 'usuarios'),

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
