<?php

namespace Tests\Unit\Models;

use App\Models\Habilidade;
use App\Models\Papel;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Tests\TestCase;

class UserHabilidadesAutomaticasTest extends TestCase
{
    public function test_gestor_recebe_automaticamente_privilegio_aprovar_por_gestor(): void
    {
        $user = new User(['tipo' => User::GESTOR]);
        $user->setRelation('papel', null);

        $habilidades = $user->listaDeHabilidades();

        $this->assertContains('privilegio_aprovar_por_gestor', $habilidades);
        $this->assertNotContains('admissao_cih_privilegio_adm', $habilidades);
        $this->assertNotContains('privilegio_gestao_rh', $habilidades);
    }

    public function test_administrador_recebe_automaticamente_habilidades_de_adm_e_gestor(): void
    {
        $user = new User(['tipo' => User::ADMINISTRADOR]);
        $user->setRelation('papel', null);

        $habilidades = $user->listaDeHabilidades();

        $esperadas = [
            'privilegio_aprovar_por_gestor',
            'admissao_cih_privilegio_adm',
            'admissao_cih_ver_todas',
            'privilegio_gestao_rh',
            'privilegio_aprovar_por_rh',
            'privilegio_aprovar_rh',
            'privilegio_processo_demitir',
            'privilegio_realizar-lancamento',
        ];

        foreach ($esperadas as $esperada) {
            $this->assertContains($esperada, $habilidades);
        }
    }

    public function test_suporte_recebe_automaticamente_habilidades_de_adm_e_gestor(): void
    {
        $user = new User(['tipo' => User::SUPORTE]);
        $user->setRelation('papel', null);

        $habilidades = $user->listaDeHabilidades();

        $esperadas = [
            'privilegio_aprovar_por_gestor',
            'admissao_cih_privilegio_adm',
            'admissao_cih_ver_todas',
            'privilegio_gestao_rh',
            'privilegio_aprovar_por_rh',
            'privilegio_aprovar_rh',
            'privilegio_processo_demitir',
            'privilegio_realizar-lancamento',
        ];

        foreach ($esperadas as $esperada) {
            $this->assertContains($esperada, $habilidades);
        }
    }

    public function test_funcionario_nao_recebe_habilidades_automaticas(): void
    {
        $user = new User(['tipo' => User::FUNCIONARIO]);
        $user->setRelation('papel', null);

        $this->assertSame([], $user->listaDeHabilidades());
    }

    public function test_combina_habilidades_do_papel_com_automaticas_sem_duplicar(): void
    {
        $papel = new Papel();
        $papel->setRelation('habilidades', new EloquentCollection([
            new Habilidade(['nome' => 'privilegio_aprovar_por_gestor']),
            new Habilidade(['nome' => 'outra_habilidade_custom']),
        ]));

        $user = new User(['tipo' => User::GESTOR]);
        $user->setRelation('papel', $papel);

        $habilidades = $user->listaDeHabilidades();

        $this->assertSame([
            'privilegio_aprovar_por_gestor',
            'outra_habilidade_custom',
        ], $habilidades);
    }
}
