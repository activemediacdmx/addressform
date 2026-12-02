<?php

declare(strict_types=1);

namespace AddressForm\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $d_codigo
 * @property string $d_asenta
 * @property int $c_tipo_asenta
 * @property int $id_mnpio
 * @property int $c_estado
 * @property int|null $id_ciudad
 * @property int $d_CP
 * @property int $c_oficina
 * @property int|null $id_asenta_cpcons
 * @property int $id_zona
 * @property-read string $codigo_postal
 * @property-read CatTipoAsenta $tipoAsentamiento
 * @property-read CatMnpio $municipio
 * @property-read CatEstado $estado
 * @property-read CatCiudad|null $ciudad
 * @property-read CatZona $zona
 */
class Asentamiento extends Model
{
    protected $table = 'asentamiento';

    public $timestamps = false;

    protected $fillable = [
        'd_codigo',
        'd_asenta',
        'c_tipo_asenta',
        'id_mnpio',
        'c_estado',
        'id_ciudad',
        'd_CP',
        'c_oficina',
        'id_asenta_cpcons',
        'id_zona',
    ];

    protected $casts = [
        'd_codigo' => 'integer',
        'c_tipo_asenta' => 'integer',
        'id_mnpio' => 'integer',
        'c_estado' => 'integer',
        'id_ciudad' => 'integer',
        'd_CP' => 'integer',
        'c_oficina' => 'integer',
        'id_asenta_cpcons' => 'integer',
        'id_zona' => 'integer',
    ];

    /**
     * Código postal formateado a 5 dígitos con ceros a la izquierda (ej. "01000").
     */
    public function getCodigoPostalAttribute(): string
    {
        return str_pad((string) $this->d_codigo, 5, '0', STR_PAD_LEFT);
    }

    /**
     * @param  Builder<Asentamiento>  $query
     * @return Builder<Asentamiento>
     */
    public function scopePorCodigoPostal(Builder $query, string|int $codigoPostal): Builder
    {
        $normalizado = (int) preg_replace('/\D+/', '', (string) $codigoPostal);

        return $query->where('d_codigo', $normalizado);
    }

    /** @return BelongsTo<CatTipoAsenta, $this> */
    public function tipoAsentamiento(): BelongsTo
    {
        return $this->belongsTo(CatTipoAsenta::class, 'c_tipo_asenta', 'c_tipo_asenta');
    }

    /** @return BelongsTo<CatMnpio, $this> */
    public function municipio(): BelongsTo
    {
        return $this->belongsTo(CatMnpio::class, 'id_mnpio', 'id_mnpio');
    }

    /** @return BelongsTo<CatEstado, $this> */
    public function estado(): BelongsTo
    {
        return $this->belongsTo(CatEstado::class, 'c_estado', 'c_estado');
    }

    /** @return BelongsTo<CatCiudad, $this> */
    public function ciudad(): BelongsTo
    {
        return $this->belongsTo(CatCiudad::class, 'id_ciudad', 'id_ciudad');
    }

    /** @return BelongsTo<CatZona, $this> */
    public function zona(): BelongsTo
    {
        return $this->belongsTo(CatZona::class, 'id_zona', 'id_zona');
    }

    /** @return HasMany<Direccion, $this> */
    public function direcciones(): HasMany
    {
        return $this->hasMany(Direccion::class, 'id_asentamiento', 'id');
    }

    /**
     * Representación estructurada para autocompletado del formulario.
     *
     * @return array<string, mixed>
     */
    public function toFormularioArray(): array
    {
        return [
            'id' => $this->id,
            'codigo_postal' => $this->codigo_postal,
            'asentamiento' => $this->d_asenta,
            'tipo_asentamiento' => $this->tipoAsentamiento?->d_tipo_asenta,
            'c_tipo_asenta' => $this->c_tipo_asenta,
            'zona' => $this->zona?->d_zona,
            'id_zona' => $this->id_zona,
            'municipio' => $this->municipio?->D_mnpio,
            'id_mnpio' => $this->id_mnpio,
            'ciudad' => $this->ciudad?->d_ciudad,
            'id_ciudad' => $this->id_ciudad,
            'estado' => $this->estado?->d_estado,
            'c_estado' => $this->c_estado,
            'd_cp' => str_pad((string) $this->d_CP, 5, '0', STR_PAD_LEFT),
            'c_oficina' => str_pad((string) $this->c_oficina, 5, '0', STR_PAD_LEFT),
        ];
    }
}
