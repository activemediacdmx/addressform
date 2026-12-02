<?php

declare(strict_types=1);

namespace AddressForm;

use AddressForm\Console\SembrarCodigosPostalesCommand;
use AddressForm\Contracts\CodigoPostalServiceInterface;
use AddressForm\Contracts\DireccionServiceInterface;
use AddressForm\Services\CodigoPostalService;
use AddressForm\Services\DireccionService;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Punto único de integración de AddressForm con Framedev / Laravel.
 *
 * Se autodescubre vía `extra.laravel.providers` en composer.json sin modificar
 * archivos núcleo del marco.
 */
class AddressFormServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/config/addressform.php', 'addressform');

        $this->app->singleton(CodigoPostalServiceInterface::class, CodigoPostalService::class);
        $this->app->singleton(DireccionServiceInterface::class, DireccionService::class);
    }

    public function boot(): void
    {
        $raiz = dirname(__DIR__);

        // Mapa polimórfico de orígenes (alias corto en BD => Modelo Eloquent)
        $this->registrarOrigenesConfigurados();

        // Vistas y componentes Blade (<x-addressform::formulario />)
        $this->loadViewsFrom($raiz.'/resources/views', 'addressform');
        Blade::anonymousComponentPath($raiz.'/resources/views/components', 'addressform');

        // Migraciones (catálogos SEPOMEX + tabla direcciones polimórfica por origen)
        $this->loadMigrationsFrom($raiz.'/database/migrations');

        // Rutas del paquete
        $this->registrarRutas($raiz);

        // Entrada opcional en el menú de usuario de Framedev
        $this->registrarMenuUsuario();

        if ($this->app->runningInConsole()) {
            $this->commands([
                SembrarCodigosPostalesCommand::class,
            ]);

            $this->publishes([
                $raiz.'/config/addressform.php' => config_path('addressform.php'),
            ], 'addressform-config');

            $this->publishes([
                $raiz.'/resources/js' => public_path('vendor/addressform/js'),
            ], 'addressform-assets');

            $this->publishes([
                $raiz.'/resources/views' => resource_path('views/vendor/addressform'),
            ], 'addressform-views');

            $this->publishes([
                $raiz.'/database/migrations' => database_path('migrations'),
            ], 'addressform-migrations');

            $this->publishes([
                $raiz.'/database/data' => database_path('data'),
            ], 'addressform-data');
        }
    }

    /**
     * Permite a cualquier paquete externo registrar su alias de origen en el
     * morphMap de Laravel (ej. `AddressFormServiceProvider::registrarOrigen('clientes', Cliente::class)`).
     *
     * @param  class-string  $modelo
     */
    public static function registrarOrigen(string $origen, string $modelo): void
    {
        $alias = trim($origen);
        if ($alias === '' || trim($modelo) === '') {
            return;
        }

        Relation::morphMap([$alias => $modelo]);
    }

    private function registrarOrigenesConfigurados(): void
    {
        /** @var array<string, string> $origenes */
        $origenes = (array) config('addressform.origenes', []);
        $mapa = [];

        foreach ($origenes as $alias => $modelo) {
            if (is_string($alias) && trim($alias) !== '' && is_string($modelo) && trim($modelo) !== '') {
                $mapa[trim($alias)] = trim($modelo);
            }
        }

        if ($mapa !== []) {
            Relation::morphMap($mapa);
        }
    }

    private function registrarRutas(string $raiz): void
    {
        if (! config('addressform.routes.enabled', true) || $this->app->routesAreCached()) {
            return;
        }

        /** @var list<string> $middleware */
        $middleware = config('addressform.routes.middleware', ['web', 'auth']);
        $prefix = (string) config('addressform.routes.prefix', 'direcciones');
        $namePrefix = (string) config('addressform.routes.name_prefix', 'addressform.');

        Route::middleware($middleware)
            ->prefix($prefix)
            ->name($namePrefix)
            ->group($raiz.'/routes/addressform.php');
    }

    /**
     * Registra "Mis direcciones" en UserMenuRegistry de Framedev cuando el
     * registro extensible está disponible en el contenedor.
     */
    private function registrarMenuUsuario(): void
    {
        if (! config('addressform.user_menu.enabled', true)) {
            return;
        }

        $registryClass = 'App\\Services\\Navigation\\UserMenuRegistry';
        if (! class_exists($registryClass) || ! $this->app->bound($registryClass)) {
            return;
        }

        $userMenu = $this->app->make($registryClass);
        if (! method_exists($userMenu, 'addItem')) {
            return;
        }

        $userMenu->addItem('addressform.direcciones', [
            'label' => (string) config('addressform.user_menu.label', 'Mis direcciones'),
            'icon' => (string) config('addressform.user_menu.icon', 'ki-filled ki-geolocation'),
            'route' => 'addressform.direcciones.index',
            'order' => (int) config('addressform.user_menu.order', 30),
        ]);
    }
}
