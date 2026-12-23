<?php

namespace App\Infrastructure\Shared\Log;

/**
 * E1-14 — Remove dados pessoais/sensíveis antes de logar ou enviar a canais externos
 * (Telegram). Mantém a estrutura e identificadores (ids, status, datas de processo) para
 * diagnóstico, conforme AGENTS.md §14 (nunca logar CPF completo, documentos, tokens).
 */
final class SanitizadorDadosSensiveis
{
    public const OMITIDO = '[omitido]';

    /** Tokens de chave que indicam dado pessoal/sensível (comparados por segmento snake_case). */
    private const TOKENS_SENSIVEIS = [
        'cpf', 'rg', 'cnh', 'pis', 'ctps', 'nis', 'nit', 'eleitor',
        'nascimento', 'naturalidade', 'filiacao', 'mae', 'pai',
        'email', 'login', 'telefone', 'telefones', 'celular', 'whatsapp', 'fone',
        'logradouro', 'endereco', 'complemento', 'bairro', 'cep',
        'banco', 'agencia', 'conta', 'pix', 'chavepix', 'tipochavepix',
        'salario', 'remuneracao',
        'senha', 'password', 'token', 'secret', 'apikey', 'chave',
        'cid', 'pcd', 'foto', 'base64', 'ip',
    ];

    /** Chaves compostas sensíveis cujos segmentos isolados não devem mascarar (ex.: "carteira", "titulo"). */
    private const CHAVES_EXATAS = ['carteira_trabalho', 'titulo_eleitor', 'orgao_expeditor', 'rg_data_emissao'];

    public static function sanitizar(mixed $dados, int $profundidade = 0): mixed
    {
        if ($profundidade > 8) {
            return '[profundidade máxima]';
        }

        if (is_object($dados)) {
            if ($dados instanceof \JsonSerializable || method_exists($dados, 'toArray')) {
                $dados = method_exists($dados, 'toArray') ? $dados->toArray() : $dados->jsonSerialize();
            } else {
                return '['.get_class($dados).']';
            }
        }

        if (! is_array($dados)) {
            return $dados;
        }

        $saida = [];
        foreach ($dados as $chave => $valor) {
            $saida[$chave] = self::sanitizarValor((string) $chave, $valor, $profundidade);
        }

        return $saida;
    }

    /** CPF/CNPJ mostrando só os 2 últimos dígitos (útil para suporte sem expor o documento). */
    public static function mascararDocumento(?string $documento): string
    {
        $digitos = preg_replace('/\D/', '', (string) $documento);
        if ($digitos === '') {
            return '';
        }

        return str_repeat('*', max(strlen($digitos) - 2, 0)).substr($digitos, -2);
    }

    /**
     * E1-16 — Mascara dados pessoais em TEXTO livre (mensagens de exceção, linhas de log).
     * Ex.: `QueryException::getMessage()` traz os bindings do SQL (CPF, e-mail, telefone).
     * CPF formatado e sequências de 11 a 13 dígitos (CPF, PIS, celular com DDI) ficam só com
     * os 2 últimos dígitos; e-mails são omitidos.
     */
    public static function mascararTexto(?string $texto): string
    {
        $texto = (string) $texto;
        if ($texto === '') {
            return '';
        }

        $texto = preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[email omitido]', $texto) ?? $texto;

        $texto = preg_replace_callback(
            '/(?<!\d)\d{3}\.\d{3}\.\d{3}-\d{2}(?!\d)/',
            static fn (array $m) => '***.***.***-'.substr($m[0], -2),
            $texto
        ) ?? $texto;

        return preg_replace_callback(
            '/(?<!\d)\d{11,13}(?!\d)/',
            static fn (array $m) => self::mascararDocumento($m[0]),
            $texto
        ) ?? $texto;
    }

    public static function chaveSensivel(string $chave): bool
    {
        if (in_array(strtolower(self::snake($chave)), self::CHAVES_EXATAS, true)) {
            return true;
        }

        $segmentos = preg_split('/[^a-z0-9]+/', strtolower(self::snake($chave))) ?: [];

        return array_intersect($segmentos, self::TOKENS_SENSIVEIS) !== [];
    }

    private static function sanitizarValor(string $chave, mixed $valor, int $profundidade): mixed
    {
        $normalizada = strtolower(self::snake($chave));

        if (in_array($normalizada, ['cpf', 'cpf_padrao', 'cpf_cnpj'], true) && is_scalar($valor)) {
            return self::mascararDocumento((string) $valor);
        }

        if (self::chaveSensivel($chave)) {
            return $valor === null || $valor === '' ? $valor : self::OMITIDO;
        }

        if (in_array($normalizada, ['nome', 'nome_completo', 'nome_social'], true) && is_string($valor)) {
            return self::mascararNome($valor);
        }

        if (is_array($valor) || is_object($valor)) {
            return self::sanitizar($valor, $profundidade + 1);
        }

        return $valor;
    }

    private static function mascararNome(string $nome): string
    {
        $partes = preg_split('/\s+/', trim($nome)) ?: [];
        if ($partes === [] || $partes[0] === '') {
            return $nome;
        }

        return $partes[0].(count($partes) > 1 ? ' ***' : '');
    }

    private static function snake(string $chave): string
    {
        return preg_replace('/(?<!^)[A-Z]/', '_$0', $chave) ?? $chave;
    }
}
