<?php

namespace App\Jobs\Admissao\Historico\AvaliacaoNoventaVencimento;

use App\Models\Sistema;
use App\Models\TipoRecebeEmail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use MasterTag\DataHora;

class AvaliacaoNoventaVencimentoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const STATUS_VENCE_HOJE = 'VENCE HOJE';
    public const STATUS_A_VENCER = 'A VENCER';

    private const COLUNAS_PRAZO = [
        'prazo_dez_inicial',
        'prazo_cinco_inicial',
        'prazo_dia_inicial',
        'prazo_dez_final',
        'prazo_cinco_final',
        'prazo_dia_final',
    ];

    public $tries = 3;

    public function __construct()
    {
    }

    //Comentar esse metodo se for usar com Job
    public function __invoke()
    {
        $this->handle();
    }

    public function handle()
    {
        $hoje = new DataHora();
        $agora = $hoje->dataCompleta();
        $hojeSql = $hoje->dataInsert();

        foreach (Sistema::listaEmpresasParaScheduleAvaliacaoExperiencia() as $empresa_id) {
            try {
                $this->processarEmpresa((int) $empresa_id, $agora, $hojeSql);
            } catch (\Throwable $e) {
                \Log::error($e->getFile() . " - " . $e->getMessage() . " - " . $e->getCode() . " - empresa {$empresa_id} Avaliacaao Noventa Vencimento");
            }
        }
    }

    private function processarEmpresa(int $empresa_id, string $agora, string $hojeSql): void
    {
        $usuarios = User::withoutGlobalScopes()
            ->paraNotificacaoEmail(TipoRecebeEmail::AVALIACAO_90_DIAS, $empresa_id)
            ->where('users.empresa_id', $empresa_id)
            ->select(['users.id', 'users.nome', 'users.login', 'users.empresa_id'])
            ->get();

        if ($usuarios->isEmpty()) {
            return;
        }

        $vencimentoParaLembrar = DB::table('avaliacao_noventa_vencimentos as anv')
            ->join('feedback_curriculos as fc', function ($join) use ($empresa_id) {
                $join->on('fc.id', '=', 'anv.feedback_id')
                    ->where('fc.empresa_id', $empresa_id)
                    ->whereNull('fc.deleted_at');
            })
            ->join('curriculos as c', function ($join) {
                $join->on('c.id', '=', 'fc.curriculo_id')
                    ->whereNull('c.deleted_at');
            })
            ->where(function ($q) use ($hojeSql) {
                foreach (self::COLUNAS_PRAZO as $coluna) {
                    $q->orWhere("anv.{$coluna}", $hojeSql);
                }
            })
            ->select([
                'c.nome as colaborador',
                'anv.prazo_dez_inicial',
                'anv.prazo_cinco_inicial',
                'anv.prazo_dia_inicial',
                'anv.prazo_dez_final',
                'anv.prazo_cinco_final',
                'anv.prazo_dia_final',
            ])
            ->get();

        $vencimentos = $this->montarVencimentos($vencimentoParaLembrar, $hojeSql);

        if (empty($vencimentos)) {
            return;
        }

        foreach ($usuarios as $usuario) {
            SendAvaliacaoNoventaVencimentoMailJob::dispatch($usuario, $vencimentos, $empresa_id);
        }

        \Log::info("E-mail de Avaliação enfileirado - empresa {$empresa_id} - usuarios: {$usuarios->count()} - itens: " . count($vencimentos) . " horario: {$agora}");
    }

    /**
     * Itens no formato esperado pelo template email.admissao.historico.avaliacaoNoventaVencimento.
     */
    public function montarVencimentos(iterable $vencimentoParaLembrar, string $hojeSql): array
    {
        $vencimentos = [];

        foreach ($vencimentoParaLembrar as $vencimento) {
            $prazoVencidoSql = null;
            $status = self::STATUS_A_VENCER;

            $prazoDezInicial = $vencimento->prazo_dez_inicial ?? null;
            $prazoCincoInicial = $vencimento->prazo_cinco_inicial ?? null;
            $prazoDiaInicial = $vencimento->prazo_dia_inicial ?? null;
            $prazoDezFinal = $vencimento->prazo_dez_final ?? null;
            $prazoCincoFinal = $vencimento->prazo_cinco_final ?? null;
            $prazoDiaFinal = $vencimento->prazo_dia_final ?? null;

            if (in_array($hojeSql, [$prazoDezInicial, $prazoCincoInicial, $prazoDiaInicial], true)) {
                $prazoVencidoSql = $prazoDiaInicial;
                $status = $prazoDiaInicial === $hojeSql ? self::STATUS_VENCE_HOJE : self::STATUS_A_VENCER;
            } elseif ($prazoDezFinal !== null
                && in_array($hojeSql, [$prazoDezFinal, $prazoCincoFinal, $prazoDiaFinal], true)) {
                $prazoVencidoSql = $prazoDiaFinal;
                $status = $prazoDiaFinal === $hojeSql ? self::STATUS_VENCE_HOJE : self::STATUS_A_VENCER;
            }

            if (empty($prazoVencidoSql)) {
                continue;
            }

            $nome = trim((string) ($vencimento->colaborador ?? ''));

            $vencimentos[] = [
                'colaborador' => $nome !== '' ? mb_strtoupper($nome, 'UTF-8') : 'Nome não disponível',
                'prazo_vencido' => Carbon::createFromFormat('Y-m-d', $prazoVencidoSql)->format('d/m/Y'),
                'status' => $status,
            ];
        }

        return $vencimentos;
    }
}
