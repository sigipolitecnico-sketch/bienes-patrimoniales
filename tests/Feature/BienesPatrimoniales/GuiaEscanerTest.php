<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('muestra la Guia Oficial del Escaner con sus 5 secciones y los 40 simbolos 2D estaticos verificados y descarga el manual PDF A4', function () {
    $seccionesProps = [];

    $this->get(route('bienes.escaner.guia'))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$seccionesProps) {
            $page->component('BienesPatrimoniales/GuiaEscaner/Index')
                ->has('secciones', 5);

            $seccionesProps = $page->toArray()['props']['secciones'] ?? [];
        });

    $totalCodigos = 0;
    foreach ($seccionesProps as $seccion) {
        foreach ($seccion['subgrupos'] as $subgrupo) {
            foreach ($subgrupo['codigos'] as $cod) {
                $totalCodigos++;
                $rutaFisica = public_path(ltrim((string) $cod['imagen_url'], '/'));
                expect(is_file($rutaFisica))->toBeTrue("Falta recurso estático {$cod['imagen_url']}");
                expect(substr((string) file_get_contents($rutaFisica), 0, 4))->toBe("\x89PNG");
            }
        }
    }

    expect($totalCodigos)->toBe(40);

    // Descarga del Manual PDF A4 listo para archivar o plastificar
    $pdfResp = $this->get(route('bienes.escaner.guia.pdf'));

    $pdfResp->assertOk();
    expect((string) $pdfResp->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr($pdfResp->getContent(), 0, 4))->toBe('%PDF');
});
