<?php

namespace App\Console\Commands;

use App\Services\ApartadoService;
use Illuminate\Console\Command;

class VencerApartadosCommand extends Command
{
    protected $signature = 'apartados:vencer';

    protected $description = 'Marca como VENCIDO los apartados vigentes cuyo plazo límite expiró y libera sus unidades comprometidas.';

    public function handle(ApartadoService $apartadoService): int
    {
        $resultado = $apartadoService->vencerApartadosExpirados();

        $this->info("Apartados vencidos procesados: {$resultado['vencidos']}.");

        return self::SUCCESS;
    }
}
