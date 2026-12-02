<?php

declare(strict_types=1);

namespace AddressForm\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id_zona
 * @property string $d_zona
 */
class CatZona extends Model
{
    protected $table = 'cat_zona';

    protected $primaryKey = 'id_zona';

    public $timestamps = false;

    protected $fillable = [
        'd_zona',
    ];

    /** @return HasMany<Asentamiento, $this> */
    public function asentamientos(): HasMany
    {
        return $this->hasMany(Asentamiento::class, 'id_zona', 'id_zona');
    }
}
