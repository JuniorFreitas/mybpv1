<?php

namespace Tests\Unit\Http\Controllers;

use App\Http\Controllers\PosAdmissaoController;
use App\Models\Formulario;
use ReflectionMethod;
use Tests\TestCase;

class PosAdmissaoControllerFormularioTest extends TestCase
{
    public function test_montar_formulario_checklist_vazio_aceita_null(): void
    {
        $controller = app(PosAdmissaoController::class);
        $method = new ReflectionMethod(PosAdmissaoController::class, 'montarFormularioChecklistVazio');
        $method->setAccessible(true);

        $resultado = $method->invoke($controller, null);

        $this->assertTrue($resultado->isEmpty());
    }

    public function test_montar_formulario_checklist_vazio_sem_setores(): void
    {
        $controller = app(PosAdmissaoController::class);
        $method = new ReflectionMethod(PosAdmissaoController::class, 'montarFormularioChecklistVazio');
        $method->setAccessible(true);

        $formulario = new Formulario();
        $formulario->setRelation('Setores', collect());

        $resultado = $method->invoke($controller, $formulario);

        $this->assertTrue($resultado->isEmpty());
    }
}
