<?php

declare(strict_types=1);

namespace AddressForm\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $usuario_id
 * @property int $id_asentamiento
 * @property string|null $etiqueta
 * @property bool $es_principal
 * @property string $calle
 * @property string $numero_exterior
 * @property string|null $numero_interior
 * @property string|null $referencias
 * @property string|null $latitud
 * @property string|null $longitud
 * @property-read Asentamiento|null $asentamiento
 * @property-read string $direccion_completa
 */
class Direccion extends Model
{
    protected $table = 'direcciones';

    protected $fillable = [
        'usuario_id',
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
        'usuario_id' => 'integer',
        'id_asentamiento' => 'integer',
        'es_principal' => 'boolean',
        'latitud' => 'decimal:8',
        'longitud' => 'decimal:8',
    ];

    /**
     * Relación con el usuario propietario (configurable para Framedev o Laravel estándar).
     *
     * @return BelongsTo<Model, $this>
     */
    public function usuario(): BelongsTo
    {
        /** @var class-string<Model> $userModel */
        $userModel = (string) config('addressform.user_model', 'App\\Models\\Usuario');

        return $this->belongsTo($userModel, 'usuario_id');
    }

    /** @return BelongsTo<Asentamiento, $this> */
    public function asentamiento(): BelongsTo
    {
        return $this->belongsTo(Asentamiento::class, 'id_asentamiento', 'id');
    }

    /**
     * @param  Builder<Direccion>  $query
     * @return Builder<Direccion>
     */
    public function scopeDeUsuario(Builder $query, int $usuarioId): Builder
    {
        return $query->where('usuario_id', $usuarioId);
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
