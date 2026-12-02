<?php

declare(strict_types=1);

namespace AddressForm\Traits;

use AddressForm\Models\Direccion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Trait reutilizable para agregar relaciones polimórficas de direcciones (1:N)
 * a cualquier modelo Eloquent (Usuario, Cliente, Proveedor, Sucursal, etc.)
 * usando las columnas (`origen`, `origen_id`) en la tabla `direcciones`.
 *
 * Incluye eliminación en cascada a nivel Eloquent al borrar definitivamente
 * el registro propietario (respetando SoftDeletes cuando aplica).
 *
 * Uso en cualquier modelo:
 *   use \AddressForm\Traits\TieneDirecciones;
 */
trait TieneDirecciones
{
    public static function bootTieneDirecciones(): void
    {
        static::deleting(static function (Model $modelo): void {
            if (method_exists($modelo, 'isForceDeleting') && ! $modelo->isForceDeleting()) {
                return;
            }

            $modelo->direcciones()->delete();
        });
    }

    /** @return MorphMany<Direccion, $this> */
    public function direcciones(): MorphMany
    {
        return $this->morphMany(Direccion::class, 'propietario', 'origen', 'origen_id');
    }

    /** @return MorphOne<Direccion, $this> */
    public function direccionPrincipal(): MorphOne
    {
        return $this->morphOne(Direccion::class, 'propietario', 'origen', 'origen_id')
            ->where('es_principal', true);
    }

    /**
     * Alias de origen utilizado por este modelo en la columna `direcciones.origen`.
     */
    public function origenDireccion(): string
    {
        return $this->getMorphClass();
    }
}
