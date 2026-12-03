<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Laboratorio;
use App\Models\Marca;
use App\Models\Medicamento;
use App\Models\Presentacion;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class MedicamentosSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Pobla el catálogo de medicamentos de forma idempotente.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Los medicamentos de demostración solo pueden generarse en local o testing.');
        }

        DB::transaction(function (): void {
            $this->call(CatalogosSeeder::class);

            $categorias = Categoria::pluck('id', 'nombre');
            $presentaciones = Presentacion::pluck('id', 'nombre');
            $marcas = Marca::pluck('id', 'nombre');
            $laboratorios = Laboratorio::pluck('id', 'nombre');

            foreach ($this->catalogItems() as $item) {
                if (Medicamento::where('codigo_barras', $item['codigo_barras'])->exists()) {
                    continue;
                }

                Medicamento::create([
                    'categoria_id' => $categorias->get($item['categoria']),
                    'presentacion_id' => $presentaciones->get($item['presentacion']),
                    'marca_id' => $marcas->get($item['marca']),
                    'laboratorio_id' => $laboratorios->get($item['laboratorio']),
                    'nombre' => $item['nombre'],
                    'principio_activo' => $item['principio_activo'],
                    'formula' => $item['formula'],
                    'descripcion' => $item['descripcion'],
                    'codigo_barras' => $item['codigo_barras'],
                    'precio_venta' => $item['precio_venta'],
                    'requiere_receta' => $item['requiere_receta'],
                    'activo' => $item['activo'],
                ]);
            }
        });
    }

    /**
     * Definición realista de medicamentos OTC, controlados/receta y descontinuados.
     *
     * @return array<int, array{
     *     codigo_barras: string,
     *     nombre: string,
     *     principio_activo: string,
     *     formula: string,
     *     descripcion: string,
     *     precio_venta: string,
     *     requiere_receta: bool,
     *     activo: bool,
     *     categoria: string,
     *     presentacion: string,
     *     marca: string,
     *     laboratorio: string,
     * }>
     */
    protected function catalogItems(): array
    {
        return [
            [
                'codigo_barras' => '7501001000011',
                'nombre' => 'Paracetamol 500 mg (Caja con 20 tabletas)',
                'principio_activo' => 'Paracetamol',
                'formula' => 'Cada tableta contiene: Paracetamol 500 mg. Excipiente c.b.p. 1 tableta.',
                'descripcion' => 'Analgésico y antipirético de venta libre indicado para dolor leve a moderado y fiebre.',
                'precio_venta' => '42.00',
                'requiere_receta' => false,
                'activo' => true,
                'categoria' => 'Analgésicos y Antipiréticos',
                'presentacion' => 'Tabletas',
                'marca' => 'Vitalis Genéricos',
                'laboratorio' => 'Laboratorios Liomont',
            ],
            [
                'codigo_barras' => '7501001000028',
                'nombre' => 'Ibuprofeno 400 mg (Caja con 20 cápsulas)',
                'principio_activo' => 'Ibuprofeno',
                'formula' => 'Cada cápsula contiene: Ibuprofeno 400 mg. Excipiente c.b.p. 1 cápsula.',
                'descripcion' => 'Antiinflamatorio no esteroideo (AINE) para alivio de dolor muscular, articular y cefalea.',
                'precio_venta' => '68.50',
                'requiere_receta' => false,
                'activo' => true,
                'categoria' => 'Analgésicos y Antipiréticos',
                'presentacion' => 'Cápsulas',
                'marca' => 'Farmabien',
                'laboratorio' => 'Laboratorios Pisa',
            ],
            [
                'codigo_barras' => '7501001000035',
                'nombre' => 'Naproxeno Sódico 550 mg (Caja con 12 tabletas)',
                'principio_activo' => 'Naproxeno sódico',
                'formula' => 'Cada tableta contiene: Naproxeno sódico 550 mg.',
                'descripcion' => 'Antiinflamatorio de acción prolongada para dolor agudo e inflamación musculoesquelética.',
                'precio_venta' => '89.00',
                'requiere_receta' => false,
                'activo' => true,
                'categoria' => 'Analgésicos y Antipiréticos',
                'presentacion' => 'Tabletas',
                'marca' => 'MedicaPlus',
                'laboratorio' => 'Laboratorios Chinoin',
            ],
            [
                'codigo_barras' => '7501001000042',
                'nombre' => 'Amoxicilina 500 mg (Caja con 12 cápsulas)',
                'principio_activo' => 'Amoxicilina trihidratada',
                'formula' => 'Cada cápsula contiene: Amoxicilina trihidratada equivalente a 500 mg de amoxicilina.',
                'descripcion' => 'Antibiótico betalactámico de amplio espectro. Dispensación exclusiva con receta médica.',
                'precio_venta' => '115.00',
                'requiere_receta' => true,
                'activo' => true,
                'categoria' => 'Antibióticos',
                'presentacion' => 'Cápsulas',
                'marca' => 'BioSalud',
                'laboratorio' => 'Laboratorios Pisa',
            ],
            [
                'codigo_barras' => '7501001000059',
                'nombre' => 'Azitromicina 500 mg (Caja con 3 tabletas)',
                'principio_activo' => 'Azitromicina dihidratada',
                'formula' => 'Cada tableta contiene: Azitromicina dihidratada equivalente a 500 mg de azitromicina.',
                'descripcion' => 'Antibiótico macrólido indicado para infecciones respiratorias y de tejidos blandos bajo receta.',
                'precio_venta' => '195.00',
                'requiere_receta' => true,
                'activo' => true,
                'categoria' => 'Antibióticos',
                'presentacion' => 'Tabletas',
                'marca' => 'MedicaPlus',
                'laboratorio' => 'Laboratorios Liomont',
            ],
            [
                'codigo_barras' => '7501001000066',
                'nombre' => 'Ciprofloxacino 500 mg (Caja con 14 tabletas)',
                'principio_activo' => 'Clorhidrato de ciprofloxacino',
                'formula' => 'Cada tableta contiene: Clorhidrato de ciprofloxacino monohidratado equivalente a 500 mg.',
                'descripcion' => 'Quinolona de segunda generación para infecciones urinarias y gastrointestinales con receta.',
                'precio_venta' => '148.00',
                'requiere_receta' => true,
                'activo' => true,
                'categoria' => 'Antibióticos',
                'presentacion' => 'Tabletas',
                'marca' => 'Vitalis Genéricos',
                'laboratorio' => 'Laboratorios Senosiain',
            ],
            [
                'codigo_barras' => '7501001000073',
                'nombre' => 'Ceftriaxona 1 g (Frasco ámpula con diluyente)',
                'principio_activo' => 'Ceftriaxona disódica',
                'formula' => 'Cada frasco ámpula contiene: Ceftriaxona sódica equivalente a 1 g de ceftriaxona.',
                'descripcion' => 'Cefalosporina parenteral de tercera generación. Requiere receta médica vigente.',
                'precio_venta' => '164.00',
                'requiere_receta' => true,
                'activo' => true,
                'categoria' => 'Antibióticos',
                'presentacion' => 'Solución inyectable',
                'marca' => 'BioSalud',
                'laboratorio' => 'Laboratorios Pisa',
            ],
            [
                'codigo_barras' => '7501001000080',
                'nombre' => 'Losartán Potásico 50 mg (Caja con 30 tabletas)',
                'principio_activo' => 'Losartán potásico',
                'formula' => 'Cada tableta contiene: Losartán potásico 50 mg.',
                'descripcion' => 'Antagonista de los receptores de angiotensina II para control de hipertensión arterial.',
                'precio_venta' => '132.00',
                'requiere_receta' => true,
                'activo' => true,
                'categoria' => 'Cardiología y Hipertensión',
                'presentacion' => 'Tabletas',
                'marca' => 'CardioVida',
                'laboratorio' => 'Laboratorios Silanes',
            ],
            [
                'codigo_barras' => '7501001000097',
                'nombre' => 'Atorvastatina 20 mg (Caja con 30 tabletas)',
                'principio_activo' => 'Atorvastatina cálcica',
                'formula' => 'Cada tableta contiene: Atorvastatina cálcica trihidratada equivalente a 20 mg.',
                'descripcion' => 'Hipolipemiante indicado para el control de colesterol LDL y prevención cardiovascular.',
                'precio_venta' => '178.00',
                'requiere_receta' => true,
                'activo' => true,
                'categoria' => 'Cardiología y Hipertensión',
                'presentacion' => 'Tabletas',
                'marca' => 'CardioVida',
                'laboratorio' => 'Laboratorios Silanes',
            ],
            [
                'codigo_barras' => '7501001000103',
                'nombre' => 'Ácido Acetilsalicílico 100 mg (Caja con 30 tabletas)',
                'principio_activo' => 'Ácido acetilsalicílico',
                'formula' => 'Cada tableta contiene: Ácido acetilsalicílico 100 mg con capa entérica.',
                'descripcion' => 'Antiagregante plaquetario de baja dosis para protección cardiovascular preventiva.',
                'precio_venta' => '54.00',
                'requiere_receta' => false,
                'activo' => true,
                'categoria' => 'Cardiología y Hipertensión',
                'presentacion' => 'Tabletas',
                'marca' => 'CardioVida',
                'laboratorio' => 'Laboratorios Liomont',
            ],
            [
                'codigo_barras' => '7501001000110',
                'nombre' => 'Omeprazol 20 mg (Frasco con 28 cápsulas)',
                'principio_activo' => 'Omeprazol',
                'formula' => 'Cada cápsula contiene: Omeprazol 20 mg en gránulos con cubierta entérica.',
                'descripcion' => 'Inhibidor de la bomba de protones para reflujo gastroesofágico y gastritis.',
                'precio_venta' => '76.00',
                'requiere_receta' => false,
                'activo' => true,
                'categoria' => 'Gastroenterología',
                'presentacion' => 'Cápsulas',
                'marca' => 'Vitalis Genéricos',
                'laboratorio' => 'Laboratorios Senosiain',
            ],
            [
                'codigo_barras' => '7501001000127',
                'nombre' => 'Subsalicilato de Bismuto 262 mg/15 ml (Frasco 240 ml)',
                'principio_activo' => 'Subsalicilato de bismuto',
                'formula' => 'Cada 100 ml contienen: Subsalicilato de bismuto 1.75 g.',
                'descripcion' => 'Auxiliar para malestar estomacal, acidez, indigestión y diarrea leve.',
                'precio_venta' => '98.00',
                'requiere_receta' => false,
                'activo' => true,
                'categoria' => 'Gastroenterología',
                'presentacion' => 'Suspensión oral',
                'marca' => 'Farmabien',
                'laboratorio' => 'Laboratorios Grossman',
            ],
            [
                'codigo_barras' => '7501001000134',
                'nombre' => 'Hidrocortisona 1% Crema (Tubo con 30 g)',
                'principio_activo' => 'Acetato de hidrocortisona',
                'formula' => 'Cada 100 g contienen: Hidrocortisona 1.0 g.',
                'descripcion' => 'Corticosteroide tópico de baja potencia para dermatitis leve, picaduras e irritación.',
                'precio_venta' => '112.00',
                'requiere_receta' => false,
                'activo' => true,
                'categoria' => 'Dermatología',
                'presentacion' => 'Crema tópica',
                'marca' => 'DermaCare',
                'laboratorio' => 'Laboratorios Grossman',
            ],
            [
                'codigo_barras' => '7501001000141',
                'nombre' => 'Diclofenaco Dietilamonio 1.16% Gel (Tubo con 60 g)',
                'principio_activo' => 'Diclofenaco dietilamonio',
                'formula' => 'Cada 100 g de gel contienen: Diclofenaco dietilamonio 1.16 g equivalente a 1 g de diclofenaco sódico.',
                'descripcion' => 'Analgésico y antiinflamatorio tópico para torceduras, golpes y dolor muscular localizado.',
                'precio_venta' => '124.00',
                'requiere_receta' => false,
                'activo' => true,
                'categoria' => 'Dermatología',
                'presentacion' => 'Crema tópica',
                'marca' => 'DermaCare',
                'laboratorio' => 'Laboratorios Chinoin',
            ],
            [
                'codigo_barras' => '7501001000158',
                'nombre' => 'Loratadina 10 mg (Caja con 20 tabletas)',
                'principio_activo' => 'Loratadina',
                'formula' => 'Cada tableta contiene: Loratadina 10 mg.',
                'descripcion' => 'Antihistamínico no sedante para rinitis alérgica y urticaria.',
                'precio_venta' => '49.00',
                'requiere_receta' => false,
                'activo' => true,
                'categoria' => 'Respiratorio y Antihistamínicos',
                'presentacion' => 'Tabletas',
                'marca' => 'Farmabien',
                'laboratorio' => 'Laboratorios Liomont',
            ],
            [
                'codigo_barras' => '7501001000165',
                'nombre' => 'Ambroxol 300 mg/100 ml (Frasco 120 ml)',
                'principio_activo' => 'Clorhidrato de ambroxol',
                'formula' => 'Cada 100 ml contienen: Clorhidrato de ambroxol 300 mg.',
                'descripcion' => 'Mucolítico y expectorante para facilitar la eliminación de secreciones bronquiales.',
                'precio_venta' => '84.00',
                'requiere_receta' => false,
                'activo' => true,
                'categoria' => 'Respiratorio y Antihistamínicos',
                'presentacion' => 'Jarabe',
                'marca' => 'MedicaPlus',
                'laboratorio' => 'Laboratorios Chinoin',
            ],
            [
                'codigo_barras' => '7501001000172',
                'nombre' => 'Complejo B + Ácido Fólico (Frasco con 30 tabletas)',
                'principio_activo' => 'Tiamina, Piridoxina, Cianocobalamina',
                'formula' => 'Tiamina 100 mg, Piridoxina 5 mg, Cianocobalamina 50 mcg, Ácido fólico 400 mcg.',
                'descripcion' => 'Suplemento multivitamínico del grupo B para apoyo metabólico y neuromuscular.',
                'precio_venta' => '139.00',
                'requiere_receta' => false,
                'activo' => true,
                'categoria' => 'Vitaminas y Suplementos',
                'presentacion' => 'Tabletas',
                'marca' => 'NutriFarma',
                'laboratorio' => 'Laboratorios Silanes',
            ],
            [
                'codigo_barras' => '7501001000189',
                'nombre' => 'Electrolitos Orales Sabor Manzana (Caja con 10 sobres)',
                'principio_activo' => 'Cloruro de sodio, Cloruro de potasio, Glucosa',
                'formula' => 'Cada sobre contiene: Glucosa anhidra 2.7 g, Cloruro de sodio 0.52 g, Citrato trisódico 0.58 g, Cloruro de potasio 0.30 g.',
                'descripcion' => 'Solución de rehidratación oral para reposición de agua y sales minerales.',
                'precio_venta' => '95.00',
                'requiere_receta' => false,
                'activo' => true,
                'categoria' => 'Vitaminas y Suplementos',
                'presentacion' => 'Sobres granulados',
                'marca' => 'NutriFarma',
                'laboratorio' => 'Laboratorios Pisa',
            ],
            [
                'codigo_barras' => '7501001000196',
                'nombre' => 'Paracetamol Pediátrico 3.2 g/100 ml (Frasco 120 ml)',
                'principio_activo' => 'Paracetamol',
                'formula' => 'Cada 100 ml contienen: Paracetamol 3.2 g.',
                'descripcion' => 'Jarabe analgésico y antipirético sabor fresa para pacientes pediátricos.',
                'precio_venta' => '74.00',
                'requiere_receta' => false,
                'activo' => true,
                'categoria' => 'Pediatría',
                'presentacion' => 'Jarabe',
                'marca' => 'InfantilCare',
                'laboratorio' => 'Laboratorios Senosiain',
            ],
            [
                'codigo_barras' => '7501001000202',
                'nombre' => 'Metformina 850 mg (Caja con 30 tabletas)',
                'principio_activo' => 'Clorhidrato de metformina',
                'formula' => 'Cada tableta contiene: Clorhidrato de metformina 850 mg.',
                'descripcion' => 'Antihiperglucemiante oral de primera línea para diabetes mellitus tipo 2. Requiere receta.',
                'precio_venta' => '92.00',
                'requiere_receta' => true,
                'activo' => true,
                'categoria' => 'Endocrinología y Diabetes',
                'presentacion' => 'Tabletas',
                'marca' => 'BioSalud',
                'laboratorio' => 'Laboratorios Silanes',
            ],
            [
                'codigo_barras' => '7501001000219',
                'nombre' => 'Hipromelosa 0.5% Lágrimas Artificiales (Gotero 15 ml)',
                'principio_activo' => 'Hipromelosa',
                'formula' => 'Cada ml contiene: Hipromelosa 5 mg.',
                'descripcion' => 'Lubricante ocular descontinuado temporalmente para pruebas de filtros de estado inactivo.',
                'precio_venta' => '118.00',
                'requiere_receta' => false,
                'activo' => false,
                'categoria' => 'Oftalmología Descontinuada',
                'presentacion' => 'Gotas oftálmicas',
                'marca' => 'Línea Histórica',
                'laboratorio' => 'Laboratorios Sophia',
            ],
            [
                'codigo_barras' => '7501001000226',
                'nombre' => 'Clonazepam 2 mg (Caja con 30 tabletas)',
                'principio_activo' => 'Clonazepam',
                'formula' => 'Cada tableta contiene: Clonazepam 2 mg.',
                'descripcion' => 'Benzodiacepina controlada de prueba en estado inactivo en catálogo comercial.',
                'precio_venta' => '210.00',
                'requiere_receta' => true,
                'activo' => false,
                'categoria' => 'Cardiología y Hipertensión',
                'presentacion' => 'Tabletas',
                'marca' => 'Línea Histórica',
                'laboratorio' => 'Laboratorio Descontinuado Norte',
            ],
        ];
    }
}
