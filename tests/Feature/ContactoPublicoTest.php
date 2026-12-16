<?php

namespace Tests\Feature;

use App\Models\Configuracion;
use Tests\MedicamentoTestCase;

class ContactoPublicoTest extends MedicamentoTestCase
{
    public function test_contact_is_a_public_page_with_a_single_reference_map_and_shared_footer(): void
    {
        foreach (['nombre_farmacia' => 'Farmacia registrada', 'telefono' => '+52 55 1234 5678', 'direccion' => 'Dirección registrada para pruebas', 'horario' => '09:00 - 18:00', 'smtp_password' => 'VALOR_INTERNO_NO_PUBLICAR'] as $key => $value) {
            Configuracion::create(['clave' => $key, 'valor' => $value]);
        }
        $response = $this->get(route('contacto'))->assertOk()->assertViewIs('catalogo-publico.contacto')
            ->assertDontSee('Abierto 24/7')->assertSee('Comunícate con nosotros')->assertSee('Mapa interactivo del centro de Texcoco')->assertSee('Farmacia registrada')
            ->assertDontSee('VALOR_INTERNO_NO_PUBLICAR')->assertDontSee('name="nombre_farmacia"', false)->assertDontSee('id="buscar-medicamentos"', false);
        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, '<iframe'));
        foreach (['+52 55 1234 5678', 'Dirección registrada para pruebas', '09:00 - 18:00'] as $value) {
            $this->assertSame(2, substr_count($html, $value));
        }
        $this->assertLessThan(strpos($html, '</main>'), strpos($html, '<iframe'));
        $this->assertStringNotContainsString('<iframe', substr($html, strpos($html, '<footer')));
        $this->assertDatabaseHas('configuraciones', ['clave' => 'nombre_farmacia', 'valor' => 'Farmacia registrada']);
        if (getenv('EXPORT_BROWSER_FIXTURES') === '1') {
            $directory = storage_path('framework/testing/carrito');
            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }
            file_put_contents($directory.'/contacto.html', $html);
        }
    }

    public function test_public_navigation_and_footers_link_to_contact_without_a_home_anchor(): void
    {
        foreach (['/farmacia', '/catalogo', '/promociones', '/categorias'] as $path) {
            $response = $this->get($path)->assertOk()->assertSee(route('contacto'))
                ->assertSee('Contacto y atención')->assertSee('Ver contacto y mapa')->assertDontSee('<iframe', false);
            $this->assertStringNotContainsString(route('farmacia').'#contacto', $response->getContent());
        }
    }

    public function test_configuration_changes_are_reflected_in_both_contact_and_the_public_footer(): void
    {
        Configuracion::create(['clave' => 'nombre_farmacia', 'valor' => 'Nombre conservado']);
        $this->actingAs($this->worker('Administrador'))->put('/admin/configuracion', [
            'telefono' => '+52 55 8765 4321', 'direccion' => 'Calle de prueba 123, Colonia Centro', 'horario' => '08:00 - 19:00',
        ])->assertSessionHasNoErrors();
        foreach (['/contacto', '/farmacia', '/catalogo', '/promociones'] as $path) {
            $this->get($path)->assertOk()->assertSee('+52 55 8765 4321')->assertSee('Calle de prueba 123, Colonia Centro')->assertSee('08:00 - 19:00');
        }
        $this->assertDatabaseHas('configuraciones', ['clave' => 'nombre_farmacia', 'valor' => 'Nombre conservado']);
    }

    public function test_missing_contact_data_is_not_replaced_with_fictitious_information(): void
    {
        $this->get('/contacto')->assertOk()->assertSee('Consulta con el personal')->assertSee('no señala la ubicación exacta')->assertDontSee('marker=');
        $this->postJson('/contacto', ['nombre_farmacia' => 'Cambio no autorizado'])->assertStatus(405);
        $this->assertDatabaseCount('configuraciones', 0);
    }
}
