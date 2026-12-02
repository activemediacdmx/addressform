<?php

declare(strict_types=1);

namespace AddressForm\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id_mnpio
 * @property int $c_mnpio
 * @property int $c_estado
 * @property string $D_mnpio
 */
class CatMnpio extends Model
{
    protected $table = 'cat_mnpio';

    protected $primaryKey = 'id_mnpio';

    public $timestamps = false;

    protected $fillable = [
        'c_mnpio',
        'c_estado',
        'D_mnpio',
    ];

    /** @return BelongsTo<CatEstado, $this> */
    public function estado(): BelongsTo
    {
        return $this->belongsTo(CatEstado::class, 'c_estado', 'c_estado');
    }

    /** @return HasMany<Asentamiento, $this> */
    public function asentamientos(): HasMany
    {
        return $this->hasMany(Asentamiento::class, 'id_mnpio', 'id_mnpio');
    }
}
