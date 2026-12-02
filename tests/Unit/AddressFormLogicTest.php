<?php

declare(strict_types=1);

namespace AddressForm\Tests\Unit;

use AddressForm\AddressFormServiceProvider;
use AddressForm\Models\Asentamiento;
use AddressForm\Models\CatCiudad;
use AddressForm\Models\CatEstado;
use AddressForm\Models\CatMnpio;
use AddressForm\Models\CatTipoAsenta;
use AddressForm\Models\CatZona;
use AddressForm\Models\Direccion;
use AddressForm\Services\CodigoPostalService;
use AddressForm\Services\DireccionService;
use AddressForm\Traits\TieneDirecciones;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AddressFormLogicTest extends TestCase
{
    protected function tearDown(): void
    {
        Relation::morphMap([], false);
        parent::tearDown();
    }

    public function test_normaliza_codigo_postal_con_ceros_a_la_izquierda(): void
    {
        $service = new CodigoPostalService();

        $this->assertSame('01000', $service->normalizarCodigoPostal('1000'));
        $this->assertSame('01000', $service->normalizarCodigoPostal('01000'));
        $this->assertSame('06700', $service->normalizarCodigoPostal('C.P. 06700'));
        $this->assertSame('', $service->normalizarCodigoPostal('abc'));
    }

    public function test_asentamiento_formatea_codigo_postal_a_cinco_digitos(): void
    {
        $asenta = new Asentamiento();
        $asenta->d_codigo = 1000;

        $this->assertSame('01000', $asenta->codigo_postal);
    }

    public function test_direccion_completa_se_forma_desde_estructura_de_directorio(): void
    {
        $estado = new CatEstado(['c_estado' => 9, 'd_estado' => 'Ciudad de México']);
        $mnpio = new CatMnpio(['c_mnpio' => 10, 'c_estado' => 9, 'D_mnpio' => 'Álvaro Obregón']);
        $ciudad = new CatCiudad(['c_cve_ciudad' => 1, 'c_estado' => 9, 'd_ciudad' => 'Ciudad de México']);
        $tipo = new CatTipoAsenta(['c_tipo_asenta' => 9, 'd_tipo_asenta' => 'Colonia']);
        $zona = new CatZona(['d_zona' => 'Urbano']);

        $asenta = new Asentamiento([
            'd_codigo' => 1000,
            'd_asenta' => 'San Ángel',
            'c_tipo_asenta' => 9,
            'id_mnpio' => 288,
            'c_estado' => 9,
            'id_ciudad' => 9,
            'd_CP' => 1001,
            'c_oficina' => 1001,
            'id_zona' => 3,
        ]);
        $asenta->setRelation('estado', $estado);
        $asenta->setRelation('municipio', $mnpio);
        $asenta->setRelation('ciudad', $ciudad);
        $asenta->setRelation('tipoAsentamiento', $tipo);
        $asenta->setRelation('zona', $zona);

        $direccion = new Direccion([
            'origen' => 'clientes',
            'origen_id' => 42,
            'calle' => 'Av. Revolución',
            'numero_exterior' => '1500',
            'numero_interior' => '4B',
        ]);
        $direccion->setRelation('asentamiento', $asenta);

        $this->assertSame('clientes', $direccion->origen);
        $this->assertSame(42, $direccion->origen_id);
        $this->assertSame(
            'Av. Revolución 1500, Int. 4B, Colonia San Ángel, C.P. 01000, Álvaro Obregón, Ciudad de México',
            $direccion->direccion_completa
        );
    }

    public function test_morph_map_registra_origenes_personalizados_con_registrar_origen(): void
    {
        $clienteFicticio = new class extends Model
        {
            use TieneDirecciones;

            protected $table = 'clientes';
        };

        AddressFormServiceProvider::registrarOrigen('clientes', $clienteFicticio::class);

        $this->assertSame($clienteFicticio::class, Relation::getMorphedModel('clientes'));
        $this->assertSame('clientes', $clienteFicticio->origenDireccion());
        $this->assertSame('usuarios', Direccion::origenPorDefecto());
    }

    public function test_direccion_service_rechaza_origen_vacio(): void
    {
        $service = new DireccionService();

        $this->expectException(InvalidArgumentException::class);
        $service->listarPorOrigen('   ', 1);
    }

    public function test_archivos_csv_de_artefactos_existen_en_el_paquete(): void
    {
        $base = dirname(__DIR__, 2).'/database/data';
        $archivos = [
            'cat_tipo_asenta.csv',
            'cat_zona.csv',
            'cat_estado.csv',
            'cat_mnpio.csv',
            'cat_ciudad.csv',
            'asentamiento.csv',
        ];

        foreach ($archivos as $archivo) {
            $this->assertFileExists($base.'/'.$archivo);
            $this->assertGreaterThan(0, filesize($base.'/'.$archivo));
        }
    }
}
