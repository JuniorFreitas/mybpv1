# GET /usuario/autenticado único por página

O layout autenticado carrega `legacy-globals.js` (IIFE) e o entry Vite. Os dois importam `utils.js`. Sem cache em `window`, cada bundle disparava o mesmo GET.

- Loader: `resources/js/usuarioAutenticado.js` (`carregarUsuarioAutenticado`)
- Objeto compartilhado: `window.AUTENTICADO` / `obterUsuarioAutenticado()`
- Consumidores: `utils.js`, mixin `Configuracoes`, `configService.getAuth()`, métodos `usuarioAutenticado()` das telas

## Gotchas

- Cache só na memória da página; F5 busca de novo. Não usar `localStorage`.
- `/broadcasting/auth` é Echo/Pusher, não é este endpoint.
- Rotas guest (`/login` etc.) e páginas sem `@auth` (`MYBP_SESSAO_AUTENTICADA`) não chamam o GET.
- `legacy-globals.js` não tem hash no nome; o layout versiona com `filemtime` para o IIFE não ficar stale em relação ao bundle Vite.
