<?php

declare(strict_types=1);

namespace App\Infrastructure\PontoEletronico;

use App\Domain\PontoEletronico\Contracts\PontoEletronicoRepository;
use App\Domain\PontoEletronico\Entities\BatidaPontoRegistrada;
use App\Domain\PontoEletronico\Entities\PeriodoPontoAutorizado;
use App\Domain\PontoEletronico\ValueObjects\CoordenadasPonto;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\Arquivo;
use App\Models\PeriodoPontoEletronico;
use App\Models\PontoEletronico;
use Illuminate\Support\Str;
use MasterTag\DataHora;

final class EloquentPontoEletronicoRepository implements PontoEletronicoRepository
{
    public function buscarPeriodoAutorizado(
        TenantId $tenantId,
        int $funcionarioId,
        int $pontoId,
        int $periodoId,
    ): ?PeriodoPontoAutorizado {
        $ponto = PontoEletronico::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $pontoId)
            ->where('funcionario_id', $funcionarioId)
            ->first(['id', 'empresa_id', 'funcionario_id', 'justificativa']);

        if (! $ponto instanceof PontoEletronico) {
            return null;
        }

        $periodoExiste = PeriodoPontoEletronico::query()
            ->where('id', $periodoId)
            ->where('ponto_id', $ponto->id)
            ->whereNull('deleted_at')
            ->exists();

        if (! $periodoExiste) {
            return null;
        }

        return new PeriodoPontoAutorizado(
            (int) $ponto->id,
            $periodoId,
            $tenantId,
            (int) $ponto->funcionario_id,
            $ponto->justificativa,
        );
    }

    /**
     * @param  array{
     *     tipo_frequencia: string|null,
     *     tempo_limite_falta: int|null,
     *     tempo_limite_saida: int|null,
     *     limite_tolerancia: int|null
     * }  $configEmpresa
     */
    public function registrarBatida(
        TenantId $tenantId,
        int $funcionarioId,
        int $jornadaId,
        int $ocorrenciaId,
        int $duracaoJornadaMinutos,
        array $configEmpresa,
        string $nomeArquivoFoto,
        string $extensaoFoto,
        int $tamanhoBytesFoto,
        CoordenadasPonto $coordenadas,
        string $dataIso,
        string $dataHoraIso,
    ): BatidaPontoRegistrada {
        $ponto = $this->resolverPontoAbertoOuDoDia($tenantId, $funcionarioId, $dataIso);

        if (! $ponto instanceof PontoEletronico) {
            $ponto = new PontoEletronico;
            $ponto->empresa_id = $tenantId->valor();
            $ponto->funcionario_id = $funcionarioId;
            $ponto->jornada_id = $jornadaId;
            $ponto->ocorrencia_id = $ocorrenciaId;
            $ponto->tipo_frequencia = (string) ($configEmpresa['tipo_frequencia'] ?? '');
            $ponto->tempo_limite_falta = (int) ($configEmpresa['tempo_limite_falta'] ?? 0);
            $ponto->tempo_limite_saida = (int) ($configEmpresa['tempo_limite_saida'] ?? 0);
            $ponto->limite_tolerancia = (int) ($configEmpresa['limite_tolerancia'] ?? 0);
            $ponto->verificado = false;
            $ponto->duracao = $duracaoJornadaMinutos;
            $ponto->save();
        }

        $arquivo = Arquivo::create([
            'quem_enviou' => $funcionarioId,
            'nome' => 'controle_ponto_id_'.$ponto->id,
            'imagem' => true,
            'layout' => 'retrato',
            'disco' => Arquivo::DISCO_PONTO_ELETRONICO,
            'extensao' => '.'.$extensaoFoto,
            'file' => $nomeArquivoFoto,
            'thumb' => $nomeArquivoFoto,
            'bytes' => $tamanhoBytesFoto,
            'temporario' => false,
            'chave' => null,
        ]);

        $periodoAberto = $ponto->PeriodosEmAberto()
            ->whereNull('deleted_at')
            ->first();

        if ($periodoAberto instanceof PeriodoPontoEletronico) {
            $periodoAberto->autenticacao_saida = Str::random(40);
            $periodoAberto->saida = $dataHoraIso;
            $periodoAberto->facial_saida = false;
            $periodoAberto->lat_saida = $coordenadas->latitude();
            $periodoAberto->long_saida = $coordenadas->longitude();
            $periodoAberto->minutos = DataHora::diferencaMinutos($periodoAberto->entrada, $dataHoraIso);
            $periodoAberto->arquivo_id_saida = $arquivo->id;
            $periodoAberto->save();

            $ponto->recalcularDuracoes();

            return new BatidaPontoRegistrada(
                (int) $ponto->id,
                (int) $periodoAberto->id,
                'saida',
                (int) $arquivo->id,
            );
        }

        $novoPeriodo = $ponto->Periodos()->create([
            'entrada' => $dataHoraIso,
            'facial_entrada' => false,
            'arquivo_id_entrada' => $arquivo->id,
            'lat_entrada' => $coordenadas->latitude(),
            'long_entrada' => $coordenadas->longitude(),
            'minutos' => 0,
        ]);
        $novoPeriodo->autenticacao_entrada = Str::random(40);
        $novoPeriodo->save();

        return new BatidaPontoRegistrada(
            (int) $ponto->id,
            (int) $novoPeriodo->id,
            'entrada',
            (int) $arquivo->id,
        );
    }

    private function resolverPontoAbertoOuDoDia(
        TenantId $tenantId,
        int $funcionarioId,
        string $dataIso,
    ): ?PontoEletronico {
        $pontoAberto = PontoEletronico::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('funcionario_id', $funcionarioId)
            ->whereHas('Periodos', function ($query) use ($dataIso): void {
                $query->whereNull('saida')
                    ->whereNull('deleted_at')
                    ->whereDate('entrada', $dataIso);
            })
            ->orderByDesc('created_at')
            ->first();

        if ($pontoAberto instanceof PontoEletronico) {
            return $pontoAberto;
        }

        return PontoEletronico::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('funcionario_id', $funcionarioId)
            ->whereDate('created_at', $dataIso)
            ->first();
    }
}
