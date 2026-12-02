<?php

declare(strict_types=1);

namespace AddressForm\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id_ciudad
 * @property int $c_cve_ciudad
 * @property int $c_estado
 * @property string $d_ciudad
 */
class CatCiudad extends Model
{
    protected $table = 'cat_ciudad';

    protected $primaryKey = 'id_ciudad';

    public $timestamps = false;

    protected $fillable = [
        'c_cve_ciudad',
        'c_estado',
        'd_ciudad',
    ];

    /** @return BelongsTo<CatEstado, $this> */
    public function estado(): BelongsTo
    {
        return $this->belongsTo(CatEstado::class, 'c_estado', 'c_estado');
    }

    /** @return HasMany<Asentamiento, $this> */
    public function asentamientos(): HasMany
    {
        return $this->hasMany(Asentamiento::class, 'id_ciudad', 'id_ciudad');
    }
}
