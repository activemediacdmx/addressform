# AddressForm (`activemediacdmx/addressform`)

Paquete Laravel reutilizable para **Framedev** que agrega búsqueda automática por **código postal SEPOMEX** y gestión de **múltiples direcciones por usuario** (`1:N`), listo para instalarse mediante `composer require` sin modificar el núcleo del framework.

## Qué incluye

- **7 migraciones** listas para `php artisan migrate`:
  1. `cat_tipo_asenta`
  2. `cat_zona`
  3. `cat_estado`
  4. `cat_mnpio`
  5. `cat_ciudad`
  6. `asentamiento` (157,813 asentamientos de México)
  7. `direcciones` (ligada directamente a `usuarios.id`, con `etiqueta`, `es_principal`, `calle`, `numero_exterior`, `numero_interior`, `referencias`, `latitud`, `longitud`)
- **Datos maestros SEPOMEX** en `database/data/*.csv` + comando `php artisan addressform:seed` (usa `LOAD DATA LOCAL INFILE` en MySQL/MariaDB cuando está habilitado y hace *fallback* automático a inserción por lotes en cualquier motor).
- **Modelos Eloquent**: `CatTipoAsenta`, `CatZona`, `CatEstado`, `CatMnpio`, `CatCiudad`, `Asentamiento`, `Direccion` (con accesor `$direccion->direccion_completa` formado automáticamente desde el directorio).
- **Trait opcional** `AddressForm\Traits\TieneDirecciones` para `App\Models\Usuario`.
- **Servicios desacoplados con interfaces**: `CodigoPostalServiceInterface` y `DireccionServiceInterface`.
- **CRUD completo** en `/direcciones` + endpoint JSON `/direcciones/buscar-cp/{codigo}`.
- **Componente Blade reutilizable** `<x-addressform::formulario />` con autocompletado en JavaScript puro (sin requerir compilación Vite).
- **Integración automática con Framedev**: se registra vía *auto-discovery* de Composer y agrega la entrada **Mis direcciones** en `UserMenuRegistry` si está disponible.

---

## Instalación en Framedev

### Opción A: Desde GitHub (VCS)

Agrega el repositorio en el `composer.json` de tu proyecto Framedev:

```json
"repositories": [
    {
        "type": "vcs",
        "url": "https://github.com/activemediacdmx/addressform.git"
    }
]
```

Luego instala el paquete:

```bash
composer require activemediacdmx/addressform
```

### Opción B: Desde carpeta local (`path`) en desarrollo

```json
"repositories": [
    {
        "type": "path",
        "url": "../addressform"
    }
]
```

```bash
composer require activemediacdmx/addressform:@dev
```

---

## Migraciones, datos SEPOMEX y assets

```bash
# 1. Ejecutar migraciones (incluye las 7 tablas del paquete)
php artisan migrate

# 2. Cargar los catálogos SEPOMEX (157,813 asentamientos)
php artisan addressform:seed

# 3. (Opcional) Publicar JavaScript estático, configuración o vistas
php artisan vendor:publish --tag=addressform-assets --force
php artisan vendor:publish --tag=addressform-config
```

> **Tip:** Si deseas recargar los catálogos desde cero ejecuta `php artisan addressform:seed --fresh`. Si tu servidor MySQL/MariaDB no tiene habilitado `LOCAL INFILE`, el comando cambia automáticamente a inserción por lotes (`--chunk=1000`).

---

## Uso

### 1. Gestión de direcciones del usuario

Visita `/direcciones` (o desde el menú de usuario **Mis direcciones**). Cada usuario autenticado puede registrar múltiples direcciones, definir una como principal, editarlas y eliminarlas.

### 2. Reutilizar el formulario en cualquier vista de Framedev

```blade
<form method="POST" action="{{ route('addressform.direcciones.store') }}">
    @csrf

    <x-addressform::formulario :direccion="$direccion ?? null" />

    <button type="submit" class="kt-btn kt-btn-primary">Guardar</button>
</form>

@push('scripts')
    <script src="{{ asset('vendor/addressform/js/addressform.js') }}"></script>
@endpush
```

### 3. Relación en el modelo `Usuario` (opcional)

```php
use AddressForm\Traits\TieneDirecciones;

class Usuario extends Authenticatable
{
    use TieneDirecciones;
}
```

Luego puedes consultar:

```php
$usuario->direcciones;
$usuario->direccionPrincipal?->direccion_completa;
```

### 4. Consulta programática de códigos postales

```php
use AddressForm\Contracts\CodigoPostalServiceInterface;

$resultado = app(CodigoPostalServiceInterface::class)->buscarPorCodigoPostal('01000');
```
