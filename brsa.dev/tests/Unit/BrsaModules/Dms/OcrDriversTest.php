<?php

namespace Tests\Unit\BrsaModules\Dms;

use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Modules\Dms\Services\Ocr\NullDriver;
use Modules\Dms\Services\Ocr\OcrUnavailableException;
use Modules\Dms\Services\Ocr\TesseractDriver;
use Modules\Dms\Services\OcrService;
use Tests\TestCase;

class OcrDriversTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Traducteur autonome : les tests OCR ne dépendent pas de la table
        // database_translations de l'application.
        $this->app->instance('translator', new Translator(new ArrayLoader(), 'fr'));
    }

    public function test_null_driver_est_desactive_proprement(): void
    {
        $driver = new NullDriver();

        $this->assertSame('null', $driver->name());
        $this->assertFalse($driver->isAvailable());
        $this->assertFalse($driver->supports('application/pdf', 'pdf'));

        $this->expectException(OcrUnavailableException::class);
        $driver->extract(__FILE__, 'image/png', 'png');
    }

    public function test_tesseract_indisponible_leve_une_erreur_claire(): void
    {
        $driver = new TesseractDriver('binary-inexistant-brsa');

        $this->assertFalse($driver->isAvailable());

        $this->expectException(OcrUnavailableException::class);
        $this->expectExceptionMessage('Tesseract');
        $driver->extract(__FILE__, 'image/png', 'png');
    }

    public function test_tesseract_supporte_pdf_et_images(): void
    {
        $driver = new TesseractDriver();

        $this->assertTrue($driver->supports('application/pdf', 'pdf'));
        $this->assertTrue($driver->supports('image/png', 'png'));
        $this->assertFalse($driver->supports('application/zip', 'zip'));
    }

    public function test_service_expose_le_driver_injecte(): void
    {
        $service = new OcrService(new NullDriver());

        $this->assertFalse($service->isEnabled());
        $this->assertSame('null', $service->driver()->name());
    }
}
