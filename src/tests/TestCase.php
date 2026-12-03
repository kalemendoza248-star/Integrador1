<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Los tests escriben datos (dentro de una transacción que se revierte) y necesitan el esquema
     * completo, así que deben correr sobre una base propia, nunca sobre la de desarrollo.
     * Ver README: sección "Pruebas automáticas".
     */
    protected function setUp(): void
    {
        parent::setUp();

        $base = (string) config('database.connections.' . config('database.default') . '.database');

        if (! str_ends_with($base, '_test')) {
            throw new RuntimeException(
                "Los tests solo pueden correr sobre una base cuyo nombre termine en _test (actual: '{$base}'). "
                . 'Consulta la sección "Pruebas automáticas" del README.'
            );
        }
    }
}
