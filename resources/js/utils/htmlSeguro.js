/**
 * Limpa HTML que vai para `v-html`: mantém formatação, imagens e estilos, e remove tudo que executa código
 * (scripts, manipuladores `on*`, URLs `javascript:`). Todo `v-html` do sistema passa por aqui.
 */
const PROIBIDAS = 'script,iframe,frame,object,embed,applet,base,meta,link,form,input,button,textarea,select,noscript,template,style,svg,math'
const URL_EXECUTAVEL = /^(javascript|vbscript|data(?!:image\/(png|jpe?g|gif|webp|bmp)[;,]))/i

export function htmlSeguro(html) {
    if (html === null || html === undefined || html === '') return ''

    // Documento solto: nada é executado nem carregado durante a leitura.
    const documento = new DOMParser().parseFromString(String(html), 'text/html')
    documento.body.querySelectorAll(PROIBIDAS).forEach((no) => no.remove())
    documento.body.querySelectorAll('*').forEach((no) => {
        Array.from(no.attributes).forEach(({ name, value }) => {
            const nome = name.toLowerCase()
            // eslint-disable-next-line no-control-regex
            const valor = value.replace(/[\u0000-\u0020]+/g, '')
            if (nome.startsWith('on') || nome === 'srcdoc' || nome === 'formaction' || URL_EXECUTAVEL.test(valor)) {
                no.removeAttribute(name)
            }
        })
    })

    return documento.body.innerHTML
}
