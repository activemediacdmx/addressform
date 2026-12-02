<?php

declare(strict_types=1);

namespace AddressForm\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $c_estado
 * @property string $d_estado
 */
class CatEstado extends Model
{
    protected $table = 'cat_estado';

    protected $primaryKey = 'c_estado';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'c_estado',
        'd_estado',
    ];

    /** @return HasMany<CatMnpio, $this> */
    public function municipios(): HasMany
    {
        return $this->hasMany(CatMnpio::class, 'c_estado', 'c_estado');
    }

    /** @return HasMany<CatCiudad, $this> */
    public function ciudades(): HasMany
    {
        return $this->hasMany(CatCiudad::class, 'c_estado', 'c_estado');
    }

    /** @return HasMany<Asentamiento, $this> */
    public function asentamientos(): HasMany
    {
        return $this->hasMany(Asentamiento::class, 'c_estado', 'c_estado');
    }
}
