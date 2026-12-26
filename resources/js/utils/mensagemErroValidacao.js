/**
 * Mensagem segura para falha HTTP de alteração.
 * Só usa `msg` quando o backend devolveu erros de validação (`erros`).
 * Respostas 400 de exceção interna continuam no fallback.
 */
export function mensagemErroValidacao(error, fallback) {
    const status = error?.response?.status
    const data = error?.response?.data
    const msg = typeof data?.msg === 'string' ? data.msg.trim() : ''

    if (status === 400 && data?.erros && msg) {
        return msg
    }

    return fallback
}
