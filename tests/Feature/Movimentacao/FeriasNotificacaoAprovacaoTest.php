<?php

namespace Tests\Feature\Movimentacao;

use App\Jobs\Movimentacao\FeriasPrevista\JobNotificacaoRecursiva;
use App\Mail\Movimentacao\FeriasPrevista\NotificacaoAprovacaoMail;
use App\Models\Cliente;
use App\Models\User;
use App\Services\Movimentacao\MovimentacaoWhatsappNotificationService;
use Database\Factories\AdmissaoFactory;
use Database\Factories\EmpresaFactory;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Support\EsquemaFerias;
use Tests\Support\EsquemaNucleo;
use Tests\TestCase;

/**
 * E2-06 — caracterização do workflow de aprovação, com Férias como representante (as 7 movimentações
 * repetem o mesmo `JobNotificacaoRecursiva`; o resto fica no E5-01). Registra o comportamento ATUAL:
 * a etapa vem só dos três `status_aprovacao_*` + existência de config de aprovação extra; um e-mail
 * por etapa (1º destinatário no `to`, o resto em `bcc`), e o job nunca dispara a etapa seguinte sozinho.
 */
class FeriasNotificacaoAprovacaoTest extends TestCase
{
    use EsquemaFerias, EsquemaNucleo;

    private Cliente $empresa;

    private User $solicitante;

    private User $gestor;

    private User $gestorAprovador;

    private User $aprovadorExtra;

    private User $rh;

    /** @var list<array{tipo: string, destinatarios: list<string>}> */
    private array $whatsapp = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false, 'mail.mailers.smtp.host' => 'smtp.teste']);
        $this->criarEsquemaNucleo();
        $this->criarEsquemaFerias();
        Cache::flush();
        Mail::fake();
        // O job guarda e-mails num `static` que sobrevive entre execuções no mesmo processo (achado: num
        // worker do Horizon, e-mail trocado só vale depois de reiniciar o worker).
        (new \ReflectionProperty(JobNotificacaoRecursiva::class, 'usuariosCarregados'))->setValue(null, []);

        $this->empresa = EmpresaFactory::new()->create();
        $this->solicitante = $this->usuario('solicitante');
        $this->gestor = $this->usuario('gestor');
        $this->gestorAprovador = $this->usuario('gestor.aprovador');
        $this->aprovadorExtra = $this->usuario('aprovador.extra');
        $this->rh = $this->usuario('rh', 'privilegio_aprovar_por_rh');
        // Nesta versão, quem recebe o aviso de RH vem do grupo cadastrado em Configurações › Notificações.
        $grupo = DB::table('notificacao_grupos')->insertGetId(['empresa_id' => $this->empresa->id, 'tipo_codigo' => 'aprovacao_rh', 'nome' => 'RH']);
        DB::table('notificacao_grupo_destinatarios')->insert(['grupo_id' => $grupo, 'user_id' => $this->rh->id]);

        $whatsapp = &$this->whatsapp;
        $this->app->instance(MovimentacaoWhatsappNotificationService::class, new class($whatsapp) extends MovimentacaoWhatsappNotificationService
        {
            public function __construct(private array &$chamadas) {}

            public function enviarNotificacaoAprovacao(int $empresaId, array $destinatariosEmails, string $modulo, string $tipo, string $url, string $nomeAprovacaoExtra = 'Aprovação Extra'): void
            {
                $this->chamadas[] = ['tipo' => $tipo, 'destinatarios' => array_values($destinatariosEmails)];
            }
        });
    }

    public function test_criacao_avisa_so_o_gestor_escolhido(): void
    {
        $this->notificar($this->ferias());

        $this->assertEnviado('criacao', ['gestor@teste.local']);
    }

    public function test_gestor_aprovou_sem_aprovacao_extra_vai_para_o_rh(): void
    {
        $this->notificar($this->ferias(['status_aprovacao_gestor' => 'aprovado', 'gestor_aprovacao_id' => $this->gestorAprovador->id]));

        $this->assertEnviado('pendente_aprovacao_rh', ['rh@teste.local', 'solicitante@teste.local', 'gestor.aprovador@teste.local']);
    }

    public function test_gestor_aprovou_com_aprovacao_extra_ativa_vai_para_os_autorizados(): void
    {
        $this->configAprovacaoExtra();

        $this->notificar($this->ferias(['status_aprovacao_gestor' => 'aprovado', 'gestor_aprovacao_id' => $this->gestorAprovador->id]));

        $this->assertEnviado('pendente_aprovacao_extra', ['aprovador.extra@teste.local', 'solicitante@teste.local', 'gestor.aprovador@teste.local']);
    }

    public function test_aprovacao_extra_aprovada_vai_para_o_rh_com_o_aprovador_extra_em_copia(): void
    {
        $this->configAprovacaoExtra();

        $this->notificar($this->ferias([
            'status_aprovacao_gestor' => 'aprovado', 'gestor_aprovacao_id' => $this->gestorAprovador->id,
            'status_aprovacao_extra' => 'aprovado', 'aprovacao_extra_id' => $this->aprovadorExtra->id,
        ]));

        $this->assertEnviado('pendente_aprovacao_rh', ['rh@teste.local', 'solicitante@teste.local', 'gestor.aprovador@teste.local', 'aprovador.extra@teste.local']);
    }

    /** Hoje: extra aprovado mas a config foi desligada depois → nenhuma etapa reconhecida, ninguém avisado. */
    public function test_extra_aprovado_com_config_desligada_nao_avisa_ninguem(): void
    {
        $this->notificar($this->ferias([
            'status_aprovacao_gestor' => 'aprovado', 'gestor_aprovacao_id' => $this->gestorAprovador->id,
            'status_aprovacao_extra' => 'aprovado', 'aprovacao_extra_id' => $this->aprovadorExtra->id,
        ]));

        Mail::assertNothingSent();
    }

    public function test_rh_aprovou_avisa_solicitante_gestor_e_extra(): void
    {
        $this->notificar($this->ferias([
            'status_aprovacao_gestor' => 'aprovado', 'gestor_aprovacao_id' => $this->gestorAprovador->id,
            'status_aprovacao_extra' => 'aprovado', 'aprovacao_extra_id' => $this->aprovadorExtra->id,
            'status_aprovacao_rh' => 'aprovado', 'rh_aprovacao_id' => $this->rh->id,
        ]));

        $this->assertEnviado('aprovado_final', ['solicitante@teste.local', 'gestor.aprovador@teste.local', 'aprovador.extra@teste.local']);
    }

    public function test_reprovado_pelo_gestor_avisa_so_o_solicitante(): void
    {
        $this->notificar($this->ferias(['status_aprovacao_gestor' => 'reprovado', 'gestor_aprovacao_id' => $this->gestorAprovador->id]));

        $this->assertEnviado('reprovado_gestor', ['solicitante@teste.local']);
    }

    /** A reprovação do gestor vence: mesmo com o RH aprovado depois, a etapa é `reprovado_gestor`. */
    public function test_reprovacao_do_gestor_tem_prioridade_sobre_aprovacao_do_rh(): void
    {
        $this->notificar($this->ferias([
            'status_aprovacao_gestor' => 'reprovado', 'gestor_aprovacao_id' => $this->gestorAprovador->id,
            'status_aprovacao_rh' => 'aprovado', 'rh_aprovacao_id' => $this->rh->id,
        ]));

        $this->assertEnviado('reprovado_gestor', ['solicitante@teste.local']);
    }

    public function test_reprovado_pelo_rh_avisa_solicitante_e_gestor_aprovador(): void
    {
        $this->notificar($this->ferias([
            'status_aprovacao_gestor' => 'aprovado', 'gestor_aprovacao_id' => $this->gestorAprovador->id,
            'status_aprovacao_rh' => 'reprovado', 'rh_aprovacao_id' => $this->rh->id,
        ]));

        $this->assertEnviado('reprovado_rh', ['solicitante@teste.local', 'gestor.aprovador@teste.local']);
    }

    public function test_usuario_inativo_nao_recebe(): void
    {
        DB::table('users')->where('id', $this->gestor->id)->update(['ativo' => false]);

        $this->notificar($this->ferias());

        Mail::assertNothingSent();
        $this->assertSame([], $this->whatsapp);
    }

    public function test_ferias_de_outra_empresa_nao_e_processada(): void
    {
        $ferias = $this->ferias();

        (new JobNotificacaoRecursiva($ferias, $this->empresa->id + 1000))->handle();

        Mail::assertNothingSent();
    }

    public function test_job_nao_dispara_a_proxima_etapa_sozinho(): void
    {
        Queue::fake();

        $this->notificar($this->ferias(['status_aprovacao_gestor' => 'aprovado', 'gestor_aprovacao_id' => $this->gestorAprovador->id]));

        Queue::assertNothingPushed();
        Mail::assertSentCount(1);
    }

    private function notificar(int $feriasId): void
    {
        (new JobNotificacaoRecursiva($feriasId, $this->empresa->id))->handle();
    }

    /** @param list<string> $destinatarios na ordem: o 1º vai no `to`, os outros em `bcc` */
    private function assertEnviado(string $tipo, array $destinatarios): void
    {
        Mail::assertSentCount(1);
        Mail::assertSent(NotificacaoAprovacaoMail::class, function (NotificacaoAprovacaoMail $mail) use ($tipo, $destinatarios) {
            $this->assertSame($tipo, $mail->dados['tipo']);
            $this->assertSame([$destinatarios[0]], array_column($mail->to, 'address'));
            $this->assertEqualsCanonicalizing(array_slice($destinatarios, 1), array_column($mail->bcc, 'address'));

            return true;
        });
        $this->assertCount(1, $this->whatsapp);
        $this->assertSame($tipo, $this->whatsapp[0]['tipo']);
        $this->assertEqualsCanonicalizing($destinatarios, $this->whatsapp[0]['destinatarios']);
    }

    /** @param array<string, mixed> $campos */
    private function ferias(array $campos = []): int
    {
        $admissao = AdmissaoFactory::new()->daEmpresa($this->empresa)->create(['data_admissao' => '2024-01-10']);
        $periodo = DB::table('periodos_aquisitivos')->insertGetId(['ano_inicial' => 2025, 'ano_final' => 2026, 'label' => '2025/2026']);

        return DB::table('ferias')->insertGetId($campos + [
            'empresa_id' => $this->empresa->id,
            'admissao_id' => $admissao->id,
            'periodo_aquisitivo_id' => $periodo,
            'data_saida' => '2026-12-01',
            'data_retorno' => '2026-12-30',
            'ultima_data' => '2026-12-30',
            'qnt_dias' => 30,
            'tem_faltas' => false,
            'solicitante_id' => $this->solicitante->id,
            'data_solicitacao' => '2026-11-01 10:00:00',
            'gestor_id' => $this->gestor->id,
        ]);
    }

    private function configAprovacaoExtra(): void
    {
        DB::table('aprovacao_extra_configs')->insert([
            'empresa_id' => $this->empresa->id,
            'tipo_processo' => 'ferias',
            'nome_aprovacao' => 'Diretoria',
            'usuarios_autorizados' => json_encode([$this->aprovadorExtra->id]),
            'ativo' => true,
        ]);
    }

    private function usuario(string $login, ?string $habilidade = null): User
    {
        $grupo = null;
        if ($habilidade !== null) {
            $grupo = DB::table('papeis')->insertGetId(['nome' => 'RH', 'descricao' => 'RH', 'empresa_id' => $this->empresa->id]);
            $hab = DB::table('habilidades')->insertGetId(['nome' => $habilidade, 'descricao' => $habilidade]);
            DB::table('papeis_habilidades')->insert(['papel_id' => $grupo, 'habilidade_id' => $hab]);
        }

        return UserFactory::new()->daEmpresa($this->empresa)->create(['login' => "{$login}@teste.local", 'grupo_id' => $grupo]);
    }
}
