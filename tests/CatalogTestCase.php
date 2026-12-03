<?php

namespace Tests;

abstract class CatalogTestCase extends PortalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->worker('Encargado de inventario'));
    }
}
