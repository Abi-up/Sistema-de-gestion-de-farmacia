<?php

namespace Database\Seeders;

use App\Models\Medicamento;
use App\Models\Receta;
use App\Services\RecetaService;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class RecetasSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Pobla recetas médicas y sus prescripciones mediante RecetaService.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Las recetas de demostración solo pueden generarse en local o testing.');
        }

        $baseHoy = Carbon::today();
        $recetaService = app(RecetaService::class);

        try {
            DB::transaction(function () use ($baseHoy, $recetaService): void {
                $this->call([
                    UsuariosAdicionalesSeeder::class,
                    MedicamentosSeeder::class,
                ]);

                $medicamentos = Medicamento::pluck('id', 'codigo_barras');

                foreach ($this->prescriptions($baseHoy) as $prescripcion) {
                    if (Receta::where('folio', $prescripcion['datos']['folio'])->exists()) {
                        continue;
                    }

                    Carbon::setTestNow($prescripcion['fecha_registro']);

                    $detalles = array_map(
                        static function (array $item) use ($medicamentos): array {
                            return [
                                'medicamento_id' => $medicamentos->get($item['codigo_barras']),
                                'dosis' => $item['dosis'],
                                'frecuencia' => $item['frecuencia'],
                                'duracion' => $item['duracion'],
                                'cantidad_prescrita' => $item['cantidad_prescrita'],
                                'indicaciones' => $item['indicaciones'],
                            ];
                        },
                        $prescripcion['detalles'],
                    );

                    $recetaService->registrarReceta($prescripcion['datos'], $detalles);
                }
            });
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * @return array<int, array{
     *     fecha_registro: Carbon,
     *     datos: array{
     *         folio: string,
     *         nombre_medico: string,
     *         cedula_profesional: string,
     *         fecha_emision: string,
     *         observaciones: string,
     *     },
     *     detalles: array<int, array{
     *         codigo_barras: string,
     *         dosis: string,
     *         frecuencia: string,
     *         duracion: string,
     *         cantidad_prescrita: int,
     *         indicaciones: string,
     *     }>
     * }>
     */
    protected function prescriptions(Carbon $baseHoy): array
    {
        return [
            [
                'fecha_registro' => $baseHoy->copy()->subDays(16)->setTime(10, 20),
                'datos' => [
                    'folio' => 'REC-2026-0001',
                    'nombre_medico' => 'Dr. Alejandro Vargas Silva',
                    'cedula_profesional' => 'CED-4829103',
                    'fecha_emision' => $baseHoy->copy()->subDays(18)->toDateString(),
                    'observaciones' => 'Paciente: Andrea López Mendoza. Infección respiratoria aguda.',
                ],
                'detalles' => [
                    [
                        'codigo_barras' => '7501001000042',
                        'dosis' => '500 mg (1 cápsula)',
                        'frecuencia' => 'Cada 8 horas',
                        'duracion' => '7 días',
                        'cantidad_prescrita' => 3,
                        'indicaciones' => 'Completar el esquema aunque desaparezcan los síntomas.',
                    ],
                    [
                        'codigo_barras' => '7501001000011',
                        'dosis' => '500 mg (1 tableta)',
                        'frecuencia' => 'Cada 8 horas si hay fiebre',
                        'duracion' => '5 días',
                        'cantidad_prescrita' => 2,
                        'indicaciones' => 'Tomar después de los alimentos.',
                    ],
                ],
            ],
            [
                'fecha_registro' => $baseHoy->copy()->subDays(12)->setTime(11, 45),
                'datos' => [
                    'folio' => 'REC-2026-0002',
                    'nombre_medico' => 'Dra. Mariana Peña Castillo',
                    'cedula_profesional' => 'CED-6194820',
                    'fecha_emision' => $baseHoy->copy()->subDays(14)->toDateString(),
                    'observaciones' => 'Paciente: Roberto Sánchez Navarro. Control cardiometabólico mensual.',
                ],
                'detalles' => [
                    [
                        'codigo_barras' => '7501001000080',
                        'dosis' => '50 mg (1 tableta)',
                        'frecuencia' => 'Cada 24 horas',
                        'duracion' => '30 días',
                        'cantidad_prescrita' => 2,
                        'indicaciones' => 'Tomar por la mañana a la misma hora.',
                    ],
                    [
                        'codigo_barras' => '7501001000097',
                        'dosis' => '20 mg (1 tableta)',
                        'frecuencia' => 'Cada 24 horas por la noche',
                        'duracion' => '30 días',
                        'cantidad_prescrita' => 2,
                        'indicaciones' => 'Evitar consumo de toronja durante el tratamiento.',
                    ],
                ],
            ],
            [
                'fecha_registro' => $baseHoy->copy()->subDays(8)->setTime(15, 10),
                'datos' => [
                    'folio' => 'REC-2026-0003',
                    'nombre_medico' => 'Dr. Héctor Salinas Ortega',
                    'cedula_profesional' => 'CED-5301944',
                    'fecha_emision' => $baseHoy->copy()->subDays(10)->toDateString(),
                    'observaciones' => 'Paciente: Valeria Castro Jiménez. Bronquitis bacteriana leve.',
                ],
                'detalles' => [
                    [
                        'codigo_barras' => '7501001000059',
                        'dosis' => '500 mg (1 tableta)',
                        'frecuencia' => 'Cada 24 horas',
                        'duracion' => '6 días',
                        'cantidad_prescrita' => 2,
                        'indicaciones' => 'Ingerir con un vaso completo de agua.',
                    ],
                    [
                        'codigo_barras' => '7501001000165',
                        'dosis' => '10 ml',
                        'frecuencia' => 'Cada 8 horas',
                        'duracion' => '7 días',
                        'cantidad_prescrita' => 1,
                        'indicaciones' => 'Utilizar vaso dosificador incluido.',
                    ],
                ],
            ],
            [
                'fecha_registro' => $baseHoy->copy()->subDays(4)->setTime(13, 0),
                'datos' => [
                    'folio' => 'REC-2026-0004',
                    'nombre_medico' => 'Dra. Claudia Méndez Ibarra',
                    'cedula_profesional' => 'CED-7740219',
                    'fecha_emision' => $baseHoy->copy()->subDays(6)->toDateString(),
                    'observaciones' => 'Paciente: Fernando Ortiz Morales. Ajuste de control glucémico.',
                ],
                'detalles' => [
                    [
                        'codigo_barras' => '7501001000202',
                        'dosis' => '850 mg (1 tableta)',
                        'frecuencia' => 'Cada 12 horas',
                        'duracion' => '60 días',
                        'cantidad_prescrita' => 4,
                        'indicaciones' => 'Tomar junto con desayuno y cena.',
                    ],
                ],
            ],
            [
                'fecha_registro' => $baseHoy->copy()->subDays(1)->setTime(16, 40),
                'datos' => [
                    'folio' => 'REC-2026-0005',
                    'nombre_medico' => 'Dr. Rodrigo Navarro Guzmán',
                    'cedula_profesional' => 'CED-8451209',
                    'fecha_emision' => $baseHoy->copy()->subDays(3)->toDateString(),
                    'observaciones' => 'Paciente: Patricia Domínguez Flores. Infección de vías urinarias.',
                ],
                'detalles' => [
                    [
                        'codigo_barras' => '7501001000066',
                        'dosis' => '500 mg (1 tableta)',
                        'frecuencia' => 'Cada 12 horas',
                        'duracion' => '10 días',
                        'cantidad_prescrita' => 2,
                        'indicaciones' => 'Mantener hidratación adecuada durante el tratamiento.',
                    ],
                    [
                        'codigo_barras' => '7501001000073',
                        'dosis' => '1 g intramuscular',
                        'frecuencia' => 'Cada 24 horas',
                        'duracion' => '3 días',
                        'cantidad_prescrita' => 3,
                        'indicaciones' => 'Aplicación por personal de enfermería.',
                    ],
                ],
            ],
            [
                'fecha_registro' => $baseHoy->copy()->subDays(2)->setTime(12, 30),
                'datos' => [
                    'folio' => 'REC-2026-0006',
                    'nombre_medico' => 'Dra. Mariana Peña Castillo',
                    'cedula_profesional' => 'CED-6194820',
                    'fecha_emision' => $baseHoy->copy()->subDays(2)->toDateString(),
                    'observaciones' => 'Paciente: Cliente Demostración. Receta vigente pendiente de surtir.',
                ],
                'detalles' => [
                    [
                        'codigo_barras' => '7501001000080',
                        'dosis' => '50 mg (1 tableta)',
                        'frecuencia' => 'Cada 24 horas',
                        'duracion' => '30 días',
                        'cantidad_prescrita' => 2,
                        'indicaciones' => 'Control de presión arterial matutino.',
                    ],
                ],
            ],
            [
                'fecha_registro' => $baseHoy->copy()->subDays(1)->setTime(10, 5),
                'datos' => [
                    'folio' => 'REC-2026-0007',
                    'nombre_medico' => 'Dr. Alejandro Vargas Silva',
                    'cedula_profesional' => 'CED-4829103',
                    'fecha_emision' => $baseHoy->copy()->subDays(1)->toDateString(),
                    'observaciones' => 'Paciente: Andrea López Mendoza. Receta vigente para seguimiento.',
                ],
                'detalles' => [
                    [
                        'codigo_barras' => '7501001000042',
                        'dosis' => '500 mg (1 cápsula)',
                        'frecuencia' => 'Cada 8 horas',
                        'duracion' => '7 días',
                        'cantidad_prescrita' => 2,
                        'indicaciones' => 'Surtido pendiente en mostrador.',
                    ],
                    [
                        'codigo_barras' => '7501001000202',
                        'dosis' => '850 mg (1 tableta)',
                        'frecuencia' => 'Cada 24 horas',
                        'duracion' => '30 días',
                        'cantidad_prescrita' => 2,
                        'indicaciones' => 'Control de glucosa en ayuno.',
                    ],
                ],
            ],
            [
                'fecha_registro' => $baseHoy->copy()->subDays(45)->setTime(9, 15),
                'datos' => [
                    'folio' => 'REC-2026-0008',
                    'nombre_medico' => 'Dr. Luis Fernando Reyes Prado',
                    'cedula_profesional' => 'CED-3902814',
                    'fecha_emision' => $baseHoy->copy()->subDays(45)->toDateString(),
                    'observaciones' => 'Receta histórica vencida (>30 días); útil para pruebas de validación de vigencia.',
                ],
                'detalles' => [
                    [
                        'codigo_barras' => '7501001000226',
                        'dosis' => '2 mg (1 tableta)',
                        'frecuencia' => 'Cada 24 horas antes de dormir',
                        'duracion' => '30 días',
                        'cantidad_prescrita' => 1,
                        'indicaciones' => 'No suspender de manera abrupta.',
                    ],
                ],
            ],
        ];
    }
}
