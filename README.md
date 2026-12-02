# AddressForm (`activemediacdmx/addressform`)

Paquete Laravel reutilizable para **Framedev** que agrega búsqueda automática por **código postal SEPOMEX** y gestión de **múltiples direcciones (`1:N`) desacopladas por origen** (`usuarios`, `clientes`, `proveedores`, `sucursales`, etc.), listo para instalarse mediante `composer require` sin modificar el núcleo del framework.

## Qué incluye

- **7 migraciones** listas para `php artisan migrate`:
  1. `cat_tipo_asenta`
  2. `cat_zona`
  3. `cat_estado`
  4. `cat_mnpio`
  5. `cat_ciudad`
  6. `asentamiento` (157,813 asentamientos de México)
  7. `direcciones` (relación polimórfica `1:N` mediante `origen` + `origen_id` con índices compuestos `(origen, origen_id)` y `(origen, origen_id, es_principal)`, sin llave foránea rígida hacia `usuarios` para soportar múltiples entidades y bases de datos, más `id_asentamiento`, `etiqueta`, `es_principal`, `calle`, `numero_exterior`, `numero_interior`, `referencias`, `latitud`, `longitud`)
- **Datos maestros SEPOMEX** en `database/data/*.csv` + comando `php artisan addressform:seed` (usa `LOAD DATA LOCAL INFILE` en MySQL/MariaDB cuando está habilitado y hace *fallback* automático a inserción por lotes en cualquier motor).
- **Modelos Eloquent**: `CatTipoAsenta`, `CatZona`, `CatEstado`, `CatMnpio`, `CatCiudad`, `Asentamiento`, `Direccion` (con relación polimórfica `propietario()`, scopes `deOrigen()`, `dePropietario()`, `deUsuario()` y accesor `$direccion->direccion_completa` formado automáticamente desde el directorio).
- **Trait reutilizable** `AddressForm\Traits\TieneDirecciones` para cualquier modelo (`Usuario`, `Cliente`, `Proveedor`, etc.), con relaciones `morphMany` / `morphOne` y eliminación en cascada automática en Eloquent (respetando `SoftDeletes`).
- **Servicios desacoplados con interfaces**: `CodigoPostalServiceInterface` y `DireccionServiceInterface` (con aislamiento estricto de `es_principal` por par `(origen, origen_id)`).
- **CRUD seguro para usuarios autenticados** en `/direcciones` (forzando siempre el origen por defecto del usuario en sesión) + endpoint JSON `/direcciones/buscar-cp/{codigo}`.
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
composer require activemediacdmx/addressform:dev-main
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

# 3. Publicar JavaScript estático (y opcionalmente configuración o vistas)
php artisan vendor:publish --tag=addressform-assets --force
php artisan vendor:publish --tag=addressform-config
```

> **Tip:** Si deseas recargar los catálogos desde cero ejecuta `php artisan addressform:seed --fresh`. Si tu servidor MySQL/MariaDB no tiene habilitado `LOCAL INFILE`, el comando cambia automáticamente a inserción por lotes (`--chunk=1000`).

---

## Arquitectura multi-origen (`origen` + `origen_id`)

La tabla `direcciones` no tiene una llave foránea fija hacia `usuarios.id`. En su lugar utiliza dos columnas:

| Columna | Tipo | Descripción |
| :--- | :--- | :--- |
| `origen` | `string(60)` | Alias legible de la tabla/entidad propietaria (ej. `'usuarios'`, `'clientes'`, `'proveedores'`). Por defecto `'usuarios'`. |
| `origen_id` | `unsignedBigInteger` | Identificador del registro en la entidad o base de datos origen. |

Esto permite:
- Compartir una sola tabla `direcciones` y un solo catálogo SEPOMEX entre Framedev y cualquier paquete externo sin alterar migraciones.
- Vincular registros que incluso vivan en **otra conexión o base de datos** (sin conflicto de llaves foráneas SQL).
- Mantener la unicidad de `es_principal` aislada por cada par `(origen, origen_id)` (por ejemplo, `usuarios #5` y `clientes #5` tienen sus propias direcciones principales independientes).

### Seguridad en el módulo `/direcciones`

Las rutas propias del paquete (`/direcciones`) están reservadas exclusivamente para el usuario autenticado: el controlador **siempre fija** `origen = config('addressform.default_origen')` (`'usuarios'`) y `origen_id = $request->user()->getKey()`, sin aceptar `origen` ni `origen_id` desde el request HTTP. Los módulos de otras entidades (`clientes`, `proveedores`, etc.) gestionan su propio origen desde sus controladores y permisos.

---

## Uso

### 1. Gestión de direcciones del usuario autenticado

Visita `/direcciones` (o desde el menú de usuario **Mis direcciones**). Cada usuario autenticado puede registrar múltiples direcciones, definir una como principal, editarlas y eliminarlas.

### 2. Vincular direcciones a cualquier modelo Eloquent (`Usuario`, `Cliente`, `Proveedor`, etc.)

#### Paso A: Registrar el alias de origen

Puedes declararlo en `config/addressform.php` (después de publicar la configuración):

```php
'origenes' => [
    'usuarios' => App\Models\Usuario::class,
    'clientes' => App\Models\Cliente::class,
    'proveedores' => App\Models\Proveedor::class,
],
```

O registrarlo dinámicamente desde el `ServiceProvider::boot()` de cualquier paquete externo:

```php
use AddressForm\AddressFormServiceProvider;
use MiPaquete\Models\Cliente;

AddressFormServiceProvider::registrarOrigen('clientes', Cliente::class);
```

#### Paso B: Agregar el trait `TieneDirecciones` al modelo

```php
use AddressForm\Traits\TieneDirecciones;
use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    use TieneDirecciones;
}
```

Con esto obtienes automáticamente:

```php
$cliente->direcciones;                              // MorphMany filtrado por origen = 'clientes'
$cliente->direccionPrincipal?->direccion_completa;  // MorphOne con es_principal = true
$cliente->origenDireccion();                        // 'clientes'
$direccion->propietario;                            // Instancia de Cliente (o Usuario, Proveedor...)
```

> Al eliminar definitivamente un modelo que use `TieneDirecciones`, el trait elimina automáticamente sus registros asociados en `direcciones` mediante el evento `deleting` de Eloquent (respetando `SoftDeletes` si el modelo lo utiliza).

### 3. Uso programático por `origen` + `origen_id` (ideal para otras bases de datos)

Si tus registros de `clientes` o `proveedores` viven en otra base de datos o prefieres operar directamente desde un controlador/servicio sin modelo Eloquent local, utiliza `DireccionServiceInterface`:

```php
use AddressForm\Contracts\DireccionServiceInterface;

$servicio = app(DireccionServiceInterface::class);

// Listar direcciones de un cliente específico
$direcciones = $servicio->listarPorOrigen('clientes', $clienteId);

// Crear dirección para un cliente (aísla es_principal dentro de 'clientes' + $clienteId)
$direccion = $servicio->crearParaOrigen('clientes', $clienteId, [
    'id_asentamiento' => 12345,
    'etiqueta' => 'Matriz',
    'es_principal' => true,
    'calle' => 'Av. Reforma',
    'numero_exterior' => '222',
]);

// Marcar como principal, actualizar o eliminar (siempre respetando el origen)
$servicio->marcarComoPrincipal($direccion);
$servicio->actualizar($direccion, ['referencias' => 'Frente a la glorieta']);
$servicio->eliminar($direccion);
```

Para el origen por defecto de usuarios también siguen disponibles los atajos `$servicio->listarPorUsuario($usuarioId)` y `$servicio->crear($usuarioId, $datos)`.

### 4. Reutilizar el formulario en cualquier vista de Framedev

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

### 5. Consulta programática de códigos postales

```php
use AddressForm\Contracts\CodigoPostalServiceInterface;

$resultado = app(CodigoPostalServiceInterface::class)->buscarPorCodigoPostal('01000');
```
