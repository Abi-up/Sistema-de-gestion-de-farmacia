<?php

namespace Tests\Feature;

use Tests\MedicamentoTestCase;

class InterfazPublicaTest extends MedicamentoTestCase
{
    public function test_catalog_pages_have_one_search_form_and_home_has_none_or_prescription_upload(): void
    {
        $med = $this->medication();
        $this->lot($med);
        foreach (['/catalogo', '/catalogo/'.$med->id] as $url) {
            $response = $this->get($url)->assertOk()->assertDontSee('Subir Receta Médica');
            $html = $response->getContent();
            $this->assertSame(1, substr_count($html, 'role="search"'));
            $this->assertSame(1, substr_count($html, 'name="q"'));
            $this->assertLessThan(strpos($html, '</header>'), strpos($html, 'id="buscar-medicamentos"'));
            $this->assertStringNotContainsString('type="file"', $html);
        }
        $this->get('/')->assertOk()->assertDontSee('role="search"', false);
        $this->get('/catalogo?q=Producto')->assertOk()->assertSee($med->nombre);
        $this->get('/catalogo?q=NoExiste')->assertOk()->assertDontSee($med->nombre);
        $this->get('/?q[]=dato-invalido')->assertOk();
    }
}
