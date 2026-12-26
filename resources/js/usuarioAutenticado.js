const CHAVE_DADOS = '__mybpUsuarioAutenticado'
const CHAVE_PROMESSA = '__mybpUsuarioAutenticadoPromise'

const ROTAS_GUEST = [
    '/login',
    '/g/login',
    '/g/register',
    '/g/password/reset',
    '/g/password/email',
    '/g/password/confirm',
    '/recupera-senha',
    '/envia-recupera-senha',
    '/g/recupera-senha',
    '/g/envia-recupera-senha',
    '/g/enviaSolicitacaoSenha'
]

export function isGuestAuthRoute() {
    if (typeof window === 'undefined') {
        return false
    }

    const path = window.location.pathname.replace(/\/+$/, '')
    return ROTAS_GUEST.some((route) => path === route || path.startsWith(`${route}/`))
}

function store() {
    if (typeof window === 'undefined') {
        return {}
    }

    if (!window[CHAVE_DADOS] || typeof window[CHAVE_DADOS] !== 'object') {
        const existente = window.AUTENTICADO && typeof window.AUTENTICADO === 'object' ? window.AUTENTICADO : {}
        window[CHAVE_DADOS] = existente
    }

    window.AUTENTICADO = window[CHAVE_DADOS]
    return window[CHAVE_DADOS]
}

export function obterUsuarioAutenticado() {
    return store()
}

function jaCarregado(dados) {
    return dados && (dados.user_id != null || dados.cliente_id != null)
}

function clienteHttp() {
    if (typeof window !== 'undefined' && window.axios) {
        return window.axios
    }

    return null
}

function urlAutenticado() {
    const base = (typeof window !== 'undefined' && window.URL_ADMIN) || '/g'
    return `${String(base).replace(/\/+$/, '')}/usuario/autenticado/`
}

/**
 * Um GET por carga de pagina. IIFE legacy-globals e o bundle Vite compartilham
 * a mesma promise/objeto em window, para as telas reutilizarem o payload.
 */
export function carregarUsuarioAutenticado() {
    const dados = obterUsuarioAutenticado()

    if (typeof window === 'undefined' || isGuestAuthRoute() || !window.MYBP_SESSAO_AUTENTICADA) {
        return Promise.resolve(dados)
    }

    if (jaCarregado(dados)) {
        return Promise.resolve(dados)
    }

    if (window[CHAVE_PROMESSA]) {
        return window[CHAVE_PROMESSA]
    }

    const http = clienteHttp()
    if (!http) {
        return Promise.resolve(dados)
    }

    window[CHAVE_PROMESSA] = http
        .get(urlAutenticado(), { errorHandle: false })
        .then((response) => {
            Object.assign(dados, response.data || {})
            return dados
        })
        .catch((error) => {
            window[CHAVE_PROMESSA] = null
            throw error
        })

    return window[CHAVE_PROMESSA]
}
