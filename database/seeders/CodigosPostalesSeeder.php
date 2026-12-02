<?php

declare(strict_types=1);

namespace AddressForm\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * CodigosPostalesSeeder
 *
 * Carga los datos maestros de SEPOMEX desde los CSV incluidos en el paquete
 * (o desde la ruta configurada en config('addressform.data_path')).
 *
 * Estrategia de carga:
 *  - En MySQL/MariaDB intenta primero LOAD DATA LOCAL INFILE (alta velocidad).
 *  - Si LOAD DATA LOCAL INFILE no está habilitado o se usa otro motor (SQLite, PgSQL),
 *    realiza automáticamente la carga por lotes (chunked inserts) con fgetcsv().
 *
 * Uso:
 *   php artisan addressform:seed
 *   php artisan db:seed --class="AddressForm\Database\Seeders\CodigosPostalesSeeder"
 */
class CodigosPostalesSeeder extends Seeder
{
    private string $dataPath;

    private int $chunkSize = 1000;

    private bool $truncate = false;

    private string $method = 'auto';

    /**
     * Definición de tablas en estricto orden de dependencias FK.
     *
     * @var list<array{
     *     tabla: string,
     *     archivo: string,
     *     columnas: list<string>,
     *     enteros: list<string>,
     *     nulos: list<string>
     * }>
     */
    private array $tablas = [
        [
            'tabla' => 'cat_tipo_asenta',
            'archivo' => 'cat_tipo_asenta.csv',
            'columnas' => ['c_tipo_asenta', 'd_tipo_asenta'],
            'enteros' => ['c_tipo_asenta'],
            'nulos' => [],
        ],
        [
            'tabla' => 'cat_zona',
            'archivo' => 'cat_zona.csv',
            'columnas' => ['id_zona', 'd_zona'],
            'enteros' => ['id_zona'],
            'nulos' => [],
        ],
        [
            'tabla' => 'cat_estado',
            'archivo' => 'cat_estado.csv',
            'columnas' => ['c_estado', 'd_estado'],
            'enteros' => ['c_estado'],
            'nulos' => [],
        ],
        [
            'tabla' => 'cat_mnpio',
            'archivo' => 'cat_mnpio.csv',
            'columnas' => ['id_mnpio', 'c_mnpio', 'c_estado', 'D_mnpio'],
            'enteros' => ['id_mnpio', 'c_mnpio', 'c_estado'],
            'nulos' => [],
        ],
        [
            'tabla' => 'cat_ciudad',
            'archivo' => 'cat_ciudad.csv',
            'columnas' => ['id_ciudad', 'c_cve_ciudad', 'c_estado', 'd_ciudad'],
            'enteros' => ['id_ciudad', 'c_cve_ciudad', 'c_estado'],
            'nulos' => [],
        ],
        [
            'tabla' => 'asentamiento',
            'archivo' => 'asentamiento.csv',
            'columnas' => [
                'id',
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
            ],
            'enteros' => [
                'id',
                'd_codigo',
                'c_tipo_asenta',
                'id_mnpio',
                'c_estado',
                'id_ciudad',
                'd_CP',
                'c_oficina',
                'id_asenta_cpcons',
                'id_zona',
            ],
            'nulos' => ['id_ciudad', 'id_asenta_cpcons'],
        ],
    ];

    public function __construct(?string $dataPath = null)
    {
        $configured = function_exists('config') ? config('addressform.data_path') : null;
        $this->dataPath = $dataPath
            ?? (is_string($configured) && $configured !== '' ? $configured : dirname(__DIR__).'/data');
    }

    public function configure(?string $dataPath = null, bool $truncate = false, int $chunkSize = 1000, string $method = 'auto'): self
    {
        if ($dataPath !== null && $dataPath !== '') {
            $this->dataPath = $dataPath;
        }
        $this->truncate = $truncate;
        $this->chunkSize = max(100, $chunkSize);
        $this->method = $method;

        return $this;
    }

    public function run(): void
    {
        $driver = DB::getDriverName();
        $esMysql = in_array($driver, ['mysql', 'mariadb'], true);

        Schema::disableForeignKeyConstraints();
        if ($esMysql) {
            DB::statement('SET UNIQUE_CHECKS=0');
            DB::statement("SET SESSION sql_mode=''");
        }

        try {
            if ($this->truncate) {
                foreach (array_reverse($this->tablas) as $spec) {
                    DB::table($spec['tabla'])->truncate();
                }
            }

            foreach ($this->tablas as $spec) {
                $this->cargarTabla($spec, $esMysql);
            }
        } finally {
            if ($esMysql) {
                DB::statement('SET UNIQUE_CHECKS=1');
            }
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * @param  array{tabla: string, archivo: string, columnas: list<string>, enteros: list<string>, nulos: list<string>}  $spec
     */
    private function cargarTabla(array $spec, bool $esMysql): void
    {
        $tabla = $spec['tabla'];
        $ruta = rtrim($this->dataPath, '/\\').DIRECTORY_SEPARATOR.$spec['archivo'];
        $this->verificarArchivo($ruta);

        if (! $this->truncate && DB::table($tabla)->exists()) {
            $totalExistente = DB::table($tabla)->count();
            $this->log("  • {$tabla}: ya contiene {$totalExistente} registros (omitido; usa --fresh para recargar)");

            return;
        }

        $this->log("  Cargando {$tabla}...");

        $cargadoConInfile = false;
        if ($esMysql && in_array($this->method, ['auto', 'infile'], true)) {
            try {
                $this->cargarConLoadDataInfile($tabla, $ruta, $spec['columnas'], $spec['nulos']);
                $cargadoConInfile = true;
            } catch (Throwable $e) {
                if ($this->method === 'infile') {
                    throw $e;
                }
                $this->log("  ! LOAD DATA LOCAL INFILE no disponible ({$e->getMessage()}); usando inserción por lotes...");
            }
        }

        if (! $cargadoConInfile) {
            $this->cargarPorLotes($tabla, $ruta, $spec['columnas'], $spec['enteros'], $spec['nulos']);
        }

        $total = DB::table($tabla)->count();
        $this->log("  ✓ {$tabla}: {$total} registros");
    }

    /**
     * @param  list<string>  $columnas
     * @param  list<string>  $nulos
     */
    private function cargarConLoadDataInfile(string $tabla, string $ruta, array $columnas, array $nulos): void
    {
        $finLinea = $this->detectarFinDeLinea($ruta);
        $rutaSql = str_replace(['\\', "'"], ['\\\\', "\\'"], $ruta);

        $listaColumnas = [];
        $setNulls = [];

        foreach ($columnas as $col) {
            if (in_array($col, $nulos, true)) {
                $listaColumnas[] = "@{$col}";
                $setNulls[] = "{$col} = NULLIF(@{$col}, '')";
            } else {
                $listaColumnas[] = $col;
            }
        }

        $clausulaSet = $setNulls !== [] ? 'SET '.implode(', ', $setNulls) : '';

        DB::unprepared("
            LOAD DATA LOCAL INFILE '{$rutaSql}'
            INTO TABLE {$tabla}
            CHARACTER SET utf8mb4
            FIELDS TERMINATED BY ','
                   ENCLOSED BY '\"'
            LINES  TERMINATED BY '{$finLinea}'
            IGNORE 1 LINES
            (".implode(', ', $listaColumnas).")
            {$clausulaSet}
        ");
    }

    /**
     * @param  list<string>  $columnas
     * @param  list<string>  $enteros
     * @param  list<string>  $nulos
     */
    private function cargarPorLotes(string $tabla, string $ruta, array $columnas, array $enteros, array $nulos): void
    {
        $handle = fopen($ruta, 'rb');
        if ($handle === false) {
            throw new RuntimeException("No se pudo abrir el archivo CSV: {$ruta}");
        }

        try {
            // Saltar encabezado
            fgetcsv($handle, 0, ',', '"', '\\');

            $lote = [];
            $numColumnas = count($columnas);
            $mapaEnteros = array_flip($enteros);
            $mapaNulos = array_flip($nulos);

            while (($fila = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                if (count($fila) < $numColumnas) {
                    continue;
                }

                $registro = [];
                foreach ($columnas as $i => $col) {
                    $valor = $fila[$i];
                    if ($valor === '' && isset($mapaNulos[$col])) {
                        $registro[$col] = null;
                    } elseif (isset($mapaEnteros[$col])) {
                        $registro[$col] = (int) $valor;
                    } else {
                        $registro[$col] = $valor;
                    }
                }

                $lote[] = $registro;

                if (count($lote) >= $this->chunkSize) {
                    DB::table($tabla)->insert($lote);
                    $lote = [];
                }
            }

            if ($lote !== []) {
                DB::table($tabla)->insert($lote);
            }
        } finally {
            fclose($handle);
        }
    }

    private function detectarFinDeLinea(string $ruta): string
    {
        $handle = fopen($ruta, 'rb');
        if ($handle === false) {
            return '\\n';
        }
        $primeraLinea = fgets($handle);
        fclose($handle);

        return is_string($primeraLinea) && str_ends_with($primeraLinea, "\r\n") ? '\\r\\n' : '\\n';
    }

    private function verificarArchivo(string $ruta): void
    {
        if (! is_file($ruta)) {
            throw new RuntimeException(
                "Archivo CSV no encontrado: {$ruta}\n".
                'Verifica la configuración addressform.data_path o publica los datos del paquete.'
            );
        }
    }

    private function log(string $mensaje): void
    {
        if ($this->command !== null) {
            $this->command->info($mensaje);
        }
    }
}
