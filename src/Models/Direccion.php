<?php

declare(strict_types=1);

namespace AddressForm\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property string $origen
 * @property int $origen_id
 * @property int $id_asentamiento
 * @property string|null $etiqueta
 * @property bool $es_principal
 * @property string $calle
 * @property string $numero_exterior
 * @property string|null $numero_interior
 * @property string|null $referencias
 * @property string|null $latitud
 * @property string|null $longitud
 * @property-read Model|null $propietario
 * @property-read Asentamiento|null $asentamiento
 * @property-read string $direccion_completa
 */
class Direccion extends Model
{
    protected $table = 'direcciones';

    protected $fillable = [
        'origen',
        'origen_id',
        'id_asentamiento',
        'etiqueta',
        'es_principal',
        'calle',
        'numero_exterior',
        'numero_interior',
        'referencias',
        'latitud',
        'longitud',
    ];

    protected $casts = [
        'origen' => 'string',
        'origen_id' => 'integer',
        'id_asentamiento' => 'integer',
        'es_principal' => 'boolean',
        'latitud' => 'decimal:8',
        'longitud' => 'decimal:8',
    ];

    /**
     * Devuelve el alias de origen por defecto para usuarios del sistema.
     */
    public static function origenPorDefecto(): string
    {
        if (function_exists('app') && app()->bound('config')) {
            $origen = trim((string) config('addressform.default_origen', 'usuarios'));
            if ($origen !== '') {
                return $origen;
            }
        }

        return 'usuarios';
    }

    /**
     * Relación polimórfica hacia el propietario (Usuario, Cliente, Proveedor, etc.)
     * resuelta mediante las columnas (`origen`, `origen_id`) y `Relation::morphMap()`.
     *
     * @return MorphTo<Model, $this>
     */
    public function propietario(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'origen', 'origen_id');
    }

    /** @return BelongsTo<Asentamiento, $this> */
    public function asentamiento(): BelongsTo
    {
        return $this->belongsTo(Asentamiento::class, 'id_asentamiento', 'id');
    }

    /**
     * Filtra direcciones por par lógico (`origen`, `origen_id`).
     *
     * @param  Builder<Direccion>  $query
     * @return Builder<Direccion>
     */
    public function scopeDeOrigen(Builder $query, string $origen, int $origenId): Builder
    {
        return $query
            ->where('origen', trim($origen))
            ->where('origen_id', $origenId);
    }

    /**
     * Filtra direcciones de una instancia de modelo Eloquent propietaria.
     *
     * @param  Builder<Direccion>  $query
     * @return Builder<Direccion>
     */
    public function scopeDePropietario(Builder $query, Model $propietario): Builder
    {
        return $query->deOrigen(
            $propietario->getMorphClass(),
            (int) $propietario->getKey()
        );
    }

    /**
     * Atajo para filtrar direcciones del origen por defecto de usuarios.
     *
     * @param  Builder<Direccion>  $query
     * @return Builder<Direccion>
     */
    public function scopeDeUsuario(Builder $query, int $usuarioId): Builder
    {
        return $query->deOrigen(static::origenPorDefecto(), $usuarioId);
    }

    /**
     * @param  Builder<Direccion>  $query
     * @return Builder<Direccion>
     */
    public function scopeConCatalogos(Builder $query): Builder
    {
        return $query->with([
            'asentamiento.tipoAsentamiento',
            'asentamiento.municipio',
            'asentamiento.ciudad',
            'asentamiento.estado',
            'asentamiento.zona',
        ]);
    }

    /**
     * Forma automáticamente la dirección completa a partir de los datos libres
     * y la estructura normalizada del directorio SEPOMEX.
     */
    public function getDireccionCompletaAttribute(): string
    {
        $partes = [];

        $lineaCalle = trim($this->calle.' '.$this->numero_exterior);
        if (filled($this->numero_interior)) {
            $lineaCalle .= ', Int. '.$this->numero_interior;
        }
        if ($lineaCalle !== '') {
            $partes[] = $lineaCalle;
        }

        $asenta = $this->asentamiento;
        if ($asenta !== null) {
            $tipo = $asenta->tipoAsentamiento?->d_tipo_asenta;
            $colonia = filled($tipo)
                ? trim($tipo.' '.$asenta->d_asenta)
                : $asenta->d_asenta;
            if ($colonia !== '') {
                $partes[] = $colonia;
            }

            $partes[] = 'C.P. '.$asenta->codigo_postal;

            $ciudad = $asenta->ciudad?->d_ciudad;
            $municipio = $asenta->municipio?->D_mnpio;
            $estado = $asenta->estado?->d_estado;

            if (filled($ciudad) && $ciudad !== $municipio && $ciudad !== $estado) {
                $partes[] = $ciudad;
            }
            if (filled($municipio)) {
                $partes[] = $municipio;
            }
            if (filled($estado)) {
                $partes[] = $estado;
            }
        }

        return implode(', ', $partes);
    }
}
