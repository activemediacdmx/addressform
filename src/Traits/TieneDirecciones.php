<?php

declare(strict_types=1);

namespace AddressForm\Traits;

use AddressForm\Models\Direccion;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Trait opcional para agregar relaciones de direcciones al modelo Usuario.
 *
 * Uso en App\Models\Usuario:
 *   use \AddressForm\Traits\TieneDirecciones;
 */
trait TieneDirecciones
{
    /** @return HasMany<Direccion, $this> */
    public function direcciones(): HasMany
    {
        return $this->hasMany(Direccion::class, 'usuario_id');
    }

    /** @return HasOne<Direccion, $this> */
    public function direccionPrincipal(): HasOne
    {
        return $this->hasOne(Direccion::class, 'usuario_id')
            ->where('es_principal', true);
    }
}
