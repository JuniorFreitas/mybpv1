<?php

declare(strict_types=1);

namespace App\Domain\Recrutamento\Services;

use App\Domain\Recrutamento\Contracts\VinculoAtivoRepository;
use App\Domain\Recrutamento\Exceptions\VinculoAtivoException;

/**
 * Protege o vínculo do colaborador contra fluxos de processo seletivo.
 *
 * Em feedback_curriculos convivem o processo seletivo e o vínculo do colaborador (admissão,
 * treinamentos, ASO, férias… usam feedback_id). Enquanto há admissão em andamento ou ativa, o
 * recrutamento, a importação e as integrações não podem trocar vaga/status/seleção desse registro
 * nem criar outro processo na mesma empresa.
 */
final class ProtecaoVinculoAtivo
{
    /** Campos do feedback que definem o processo/vaga e não podem mudar com vínculo ativo. */
    public const CAMPOS_PROTEGIDOS = [
        'vaga_id',
        'vagas_abertas_id',
        'selecionado',
        'status',
        'cliente_id',
        'empresa_id',
        'curriculo_id',
    ];

    public function __construct(private readonly VinculoAtivoRepository $vinculos) {}

    /**
     * Fluxo de recrutamento/importação vai atualizar um feedback existente.
     *
     * @param  array<string, mixed>  $atuais  valores gravados (sem casts)
     * @param  array<string, mixed>  $novos  só as chaves enviadas são comparadas
     *
     * @throws VinculoAtivoException
     */
    public function garantirQuePodeAlterarFeedback(int $feedbackId, array $atuais, array $novos): void
    {
        $alterados = [];
        foreach (self::CAMPOS_PROTEGIDOS as $campo) {
            if (array_key_exists($campo, $novos) && $this->normalizar($atuais[$campo] ?? null) !== $this->normalizar($novos[$campo])) {
                $alterados[] = $campo;
            }
        }

        if ($alterados === []) {
            return;
        }

        $status = $this->vinculos->statusAdmissaoAtiva($feedbackId);
        if ($status === null) {
            return;
        }

        throw new VinculoAtivoException(
            "Este candidato já está com admissão {$status}. Vaga, status e seleção não podem ser alterados pelo recrutamento: "
            .'use a tela de Admissão, Mudança de Cargo ou Transferência para não perder o histórico do colaborador.',
            $feedbackId,
            $status,
            $alterados,
        );
    }

    /**
     * Fluxo vai CRIAR um novo processo para o currículo nesta empresa.
     *
     * @throws VinculoAtivoException
     */
    public function garantirSemVinculoAtivoNaEmpresa(int $curriculoId, int $empresaId): void
    {
        $vinculo = $this->vinculos->vinculoAtivoNaEmpresa($curriculoId, $empresaId);
        if ($vinculo === null) {
            return;
        }

        $status = $vinculo['status'];

        throw new VinculoAtivoException(
            "Esta pessoa já possui admissão {$status} nesta empresa. Não é possível abrir outro processo para ela sem antes encerrar o vínculo atual.",
            $vinculo['feedback_id'],
            $status,
        );
    }

    private function normalizar(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (is_bool($valor)) {
            return $valor ? '1' : '0';
        }

        return trim((string) $valor);
    }
}
