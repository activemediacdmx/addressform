<?php

declare(strict_types=1);

namespace AddressForm\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $c_tipo_asenta
 * @property string $d_tipo_asenta
 */
class CatTipoAsenta extends Model
{
    protected $table = 'cat_tipo_asenta';

    protected $primaryKey = 'c_tipo_asenta';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'c_tipo_asenta',
        'd_tipo_asenta',
    ];

    /** @return HasMany<Asentamiento, $this> */
    public function asentamientos(): HasMany
    {
        return $this->hasMany(Asentamiento::class, 'c_tipo_asenta', 'c_tipo_asenta');
    }
}
