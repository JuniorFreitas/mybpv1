<?php

namespace Tests\Unit\Http\Controllers;

use App\Http\Controllers\HomeController;
use ReflectionMethod;
use Tests\TestCase;

class HomeControllerDownloadTest extends TestCase
{
    public function test_content_type_csv_xlsx_e_pdf(): void
    {
        $controller = new HomeController();
        $metodo = new ReflectionMethod(HomeController::class, 'contentTypeExportacao');
        $metodo->setAccessible(true);

        $this->assertSame('text/csv; charset=UTF-8', $metodo->invoke($controller, 'relatorio.csv'));
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $metodo->invoke($controller, 'relatorio.XLSX')
        );
        $this->assertSame('application/pdf', $metodo->invoke($controller, 'doc.pdf'));
        $this->assertNull($metodo->invoke($controller, 'arquivo.bin'));
    }

}
