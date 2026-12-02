<?php

declare(strict_types=1);

namespace AddressForm\Console;

use AddressForm\Database\Seeders\CodigosPostalesSeeder;
use Illuminate\Console\Command;

class SembrarCodigosPostalesCommand extends Command
{
    protected $signature = 'addressform:seed
        {--fresh : Vacía los catálogos SEPOMEX antes de volver a cargarlos}
        {--path= : Ruta alternativa al directorio con los archivos CSV}
        {--chunk=1000 : Tamaño de lote cuando se usa inserción por bloques}
        {--method=auto : Método de carga: auto, infile o insert}';

    protected $description = 'Carga los catálogos de códigos postales SEPOMEX (157k+ asentamientos) incluidos en AddressForm.';

    public function handle(): int
    {
        $this->info('Iniciando carga de catálogos postales SEPOMEX (AddressForm)...');

        $seeder = new CodigosPostalesSeeder();
        $seeder->setCommand($this);
        $seeder->configure(
            dataPath: is_string($this->option('path')) ? $this->option('path') : null,
            truncate: (bool) $this->option('fresh'),
            chunkSize: (int) $this->option('chunk'),
            method: (string) $this->option('method'),
        );

        $seeder->run();

        $this->info('Catálogos SEPOMEX cargados correctamente.');

        return self::SUCCESS;
    }
}
