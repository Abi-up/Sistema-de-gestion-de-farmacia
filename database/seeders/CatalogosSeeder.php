<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Laboratorio;
use App\Models\Marca;
use App\Models\Presentacion;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class CatalogosSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Pobla categorías, presentaciones, marcas y laboratorios farmacéuticos de forma idempotente.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Los catálogos de demostración solo pueden generarse en local o testing.');
        }

        DB::transaction(function (): void {
            $this->seedCategorias();
            $this->seedPresentaciones();
            $this->seedMarcas();
            $this->seedLaboratorios();
        });
    }

    protected function seedCategorias(): void
    {
        /** @var array<int, array{nombre: string, descripcion: string, activo: bool}> $categorias */
        $categorias = [
            ['nombre' => 'Analgésicos y Antipiréticos', 'descripcion' => 'Medicamentos para el control del dolor leve a moderado y reducción de la fiebre.', 'activo' => true],
            ['nombre' => 'Antibióticos', 'descripcion' => 'Antimicrobianos de prescripción médica para infecciones bacterianas.', 'activo' => true],
            ['nombre' => 'Cardiología y Hipertensión', 'descripcion' => 'Tratamientos crónicos para presión arterial y salud cardiovascular.', 'activo' => true],
            ['nombre' => 'Gastroenterología', 'descripcion' => 'Antiácidos, inhibidores de bomba y reguladores digestivos.', 'activo' => true],
            ['nombre' => 'Dermatología', 'descripcion' => 'Cremas, ungüentos y soluciones para afecciones cutáneas.', 'activo' => true],
            ['nombre' => 'Respiratorio y Antihistamínicos', 'descripcion' => 'Alivio de síntomas alérgicos, congestión y vías respiratorias.', 'activo' => true],
            ['nombre' => 'Vitaminas y Suplementos', 'descripcion' => 'Complejos vitamínicos, minerales y apoyo nutricional.', 'activo' => true],
            ['nombre' => 'Pediatría', 'descripcion' => 'Formulaciones y dosificaciones adaptadas para uso infantil.', 'activo' => true],
            ['nombre' => 'Endocrinología y Diabetes', 'descripcion' => 'Control glucémico y terapias metabólicas bajo supervisión médica.', 'activo' => true],
            ['nombre' => 'Oftalmología Descontinuada', 'descripcion' => 'Línea histórica de prueba para verificar filtros de categorías inactivas.', 'activo' => false],
        ];

        foreach ($categorias as $item) {
            Categoria::firstOrCreate(
                ['nombre' => $item['nombre']],
                [
                    'descripcion' => $item['descripcion'],
                    'activo' => $item['activo'],
                ],
            );
        }
    }

    protected function seedPresentaciones(): void
    {
        /** @var array<int, array{nombre: string, descripcion: string, activo: bool}> $presentaciones */
        $presentaciones = [
            ['nombre' => 'Tabletas', 'descripcion' => 'Comprimidos orales en blíster o frasco.', 'activo' => true],
            ['nombre' => 'Cápsulas', 'descripcion' => 'Cápsulas duras o blandas de administración oral.', 'activo' => true],
            ['nombre' => 'Jarabe', 'descripcion' => 'Solución oral líquida con vaso o cuchara dosificadora.', 'activo' => true],
            ['nombre' => 'Suspensión oral', 'descripcion' => 'Suspensión líquida o polvo para reconstituir.', 'activo' => true],
            ['nombre' => 'Solución inyectable', 'descripcion' => 'Ámpulas o frascos ámpula estériles de uso parenteral.', 'activo' => true],
            ['nombre' => 'Crema tópica', 'descripcion' => 'Emulsión dermatológica de aplicación externa.', 'activo' => true],
            ['nombre' => 'Gotas oftálmicas', 'descripcion' => 'Frasco gotero estéril de administración ocular.', 'activo' => true],
            ['nombre' => 'Sobres granulados', 'descripcion' => 'Polvo o granulado en sobres monodosis.', 'activo' => true],
            ['nombre' => 'Supositorios', 'descripcion' => 'Presentación histórica inactiva para pruebas de catálogo.', 'activo' => false],
        ];

        foreach ($presentaciones as $item) {
            Presentacion::firstOrCreate(
                ['nombre' => $item['nombre']],
                [
                    'descripcion' => $item['descripcion'],
                    'activo' => $item['activo'],
                ],
            );
        }
    }

    protected function seedMarcas(): void
    {
        /** @var array<int, array{nombre: string, activo: bool}> $marcas */
        $marcas = [
            ['nombre' => 'Vitalis Genéricos', 'activo' => true],
            ['nombre' => 'Farmabien', 'activo' => true],
            ['nombre' => 'MedicaPlus', 'activo' => true],
            ['nombre' => 'BioSalud', 'activo' => true],
            ['nombre' => 'CardioVida', 'activo' => true],
            ['nombre' => 'DermaCare', 'activo' => true],
            ['nombre' => 'InfantilCare', 'activo' => true],
            ['nombre' => 'NutriFarma', 'activo' => true],
            ['nombre' => 'Línea Histórica', 'activo' => false],
        ];

        foreach ($marcas as $item) {
            Marca::firstOrCreate(
                ['nombre' => $item['nombre']],
                ['activo' => $item['activo']],
            );
        }
    }

    protected function seedLaboratorios(): void
    {
        /** @var array<int, array{nombre: string, direccion: string, telefono: string, correo: string, activo: bool}> $laboratorios */
        $laboratorios = [
            [
                'nombre' => 'Laboratorios Pisa',
                'direccion' => 'Av. España 1840, Col. Moderna, Guadalajara, Jalisco',
                'telefono' => '3336781000',
                'correo' => 'contacto.pisa@vitalis.test',
                'activo' => true,
            ],
            [
                'nombre' => 'Laboratorios Liomont',
                'direccion' => 'Adolfo López Mateos 68, Cuajimalpa, Ciudad de México',
                'telefono' => '5558141200',
                'correo' => 'contacto.liomont@vitalis.test',
                'activo' => true,
            ],
            [
                'nombre' => 'Laboratorios Senosiain',
                'direccion' => 'Camino a San Luis Rey 221, Celaya, Guanajuato',
                'telefono' => '4616142500',
                'correo' => 'contacto.senosiain@vitalis.test',
                'activo' => true,
            ],
            [
                'nombre' => 'Laboratorios Silanes',
                'direccion' => 'Eje 3 Norte 200, Azcapotzalco, Ciudad de México',
                'telefono' => '5554883700',
                'correo' => 'contacto.silanes@vitalis.test',
                'activo' => true,
            ],
            [
                'nombre' => 'Laboratorios Sophia',
                'direccion' => 'Paseo del Norte 5255, Zapopan, Jalisco',
                'telefono' => '3330014200',
                'correo' => 'contacto.sophia@vitalis.test',
                'activo' => true,
            ],
            [
                'nombre' => 'Laboratorios Chinoin',
                'direccion' => 'Lago Tangañica 18, Miguel Hidalgo, Ciudad de México',
                'telefono' => '5552623100',
                'correo' => 'contacto.chinoin@vitalis.test',
                'activo' => true,
            ],
            [
                'nombre' => 'Laboratorios Grossman',
                'direccion' => 'Calz. de Tlalpan 2021, Coyoacán, Ciudad de México',
                'telefono' => '5550004900',
                'correo' => 'contacto.grossman@vitalis.test',
                'activo' => true,
            ],
            [
                'nombre' => 'Laboratorio Descontinuado Norte',
                'direccion' => 'Parque Industrial Norte 12, Monterrey, Nuevo León',
                'telefono' => '8180009900',
                'correo' => 'inactivo.norte@vitalis.test',
                'activo' => false,
            ],
        ];

        foreach ($laboratorios as $item) {
            Laboratorio::firstOrCreate(
                ['nombre' => $item['nombre']],
                [
                    'direccion' => $item['direccion'],
                    'telefono' => $item['telefono'],
                    'correo' => $item['correo'],
                    'activo' => $item['activo'],
                ],
            );
        }
    }
}
