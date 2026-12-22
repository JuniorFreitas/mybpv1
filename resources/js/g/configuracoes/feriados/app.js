import { createApp } from 'vue'
import { registerGlobals } from '../../../registerGlobals'

const app = createApp({
    data() {
        return {
            tituloJanela: 'Cadastrando feriado',
            preloadAjax: false,
            editando: false,

            cadastrado: false,
            atualizado: false,
            apagado: false,
            data: '',

            erros: [],

            lista: [],
            dados: {},
            controle: {
                carregando: false,
                dados: {}
            }
        }
    },
    methods: {
        formNovo: function () {
            $('#form')[0].reset()
            this.cadastrado = false
            this.atualizado = false
            this.editando = false
            this.tituloJanela = 'Cadastrando feriado'
            formReset()
            setupCampo()
        },
        cadastrar: function () {
            $('#janelaCadastrar :input:visible:enabled').trigger('blur')
            if ($('#janelaCadastrar :input:visible:enabled.is-invalid').length) {
                alert('Verificar os erros')
                return false
            }
            this.erros = []
            var dados = {}
            dados.descricao = $('#descricao').val()
            dados.data = $('#data').val()
            dados.ativo = $('#ativo').val()

            this.preloadAjax = true
            $.post(URL_ADMIN + '/feriados', dados)
                .done((data) => {
                    raiz.preloadAjax = false
                    raiz.cadastrado = true
                    $('#controle button:eq(0)').click()
                })
                .fail((data) => {
                    raiz.preloadAjax = false
                    //raiz.erros = data.responseJSON.erros;
                    //alert(data.responseJSON.msg);
                    mostraErro(data.responseJSON)
                })
        },
        formAlterar: function (id) {
            raiz.id = id

            this.cadastrado = false
            this.atualizado = false
            this.editando = false
            this.tituloJanela = 'Alterando feriado'

            this.erros = []
            this.preloadAjax = true
            formReset()

            $.get(URL_ADMIN + '/feriados/' + id + '/editar')
                .done((data) => {
                    $('#descricao').val(data.descricao)
                    $('#data').val(data.data)
                    $('#ativo').val(data.ativo.toString())
                    raiz.editando = true
                    raiz.preloadAjax = false
                    setupCampo()
                })
                .fail((data) => {
                    raiz.preloadAjax = false
                    raiz.erros = data.responseJSON.erros
                    mostraErro(data.responseJSON)
                })
        },
        alterar: function () {
            $('#janelaCadastrar :input:visible:enabled').trigger('blur')
            if ($('#janelaCadastrar :input:visible.is-invalid').length) {
                alert('Verificar os erros')
                return false
            }

            this.erros = []
            var dados = {}
            dados.descricao = $('#descricao').val()
            dados.data = $('#data').val()
            dados.ativo = $('#ativo').val()
            dados._method = 'PUT'
            this.preloadAjax = true

            $.post(URL_ADMIN + '/feriados/' + this.id, dados)
                .done((data) => {
                    raiz.preloadAjax = false
                    raiz.atualizado = true
                    $('#controle button:eq(0)').click()
                })
                .fail((data) => {
                    raiz.preloadAjax = false
                    //raiz.erros = data.responseJSON.erros;
                    //alert(data.responseJSON.msg);
                })
        },
        janelaConfirmar: function (id) {
            raiz.id = id
            this.apagado = false

            this.erros = []
            this.preloadAjax = false
        },
        apagar: function () {
            this.erros = []
            var dados = {}
            dados._method = 'DELETE'
            this.preloadAjax = true

            $.post(URL_ADMIN + '/feriados/' + this.id, dados)
                .done((data) => {
                    raiz.preloadAjax = false
                    raiz.apagado = true
                    $('#controle button:eq(0)').click()
                })
                .fail((data) => {
                    raiz.preloadAjax = false
                    raiz.erros = data.erros
                    mostraErro(data.responseJSON)
                })
        },

        carregou: function (dados) {
            this.lista = dados
            this.controle.carregando = false
        },
        carregando: function () {
            this.controle.carregando = true
        }
    }
})

registerGlobals(app)
// `app` é a aplicação; o estado e os métodos da tela ficam no componente raiz, devolvido pelo mount.
const raiz = app.mount('#app')

$().ready(function () {
    $('#janelaCadastrar').on('shown.bs.modal', function () {
        $('#descricao').focus() // ja foca no descricao quando a janela abrir
    })
    $('#btnAtualizar').on('click', atualizar)
    atualizar()

    $('#formBusca').on('submit', function (e) {
        e.preventDefault()
        raiz.controle.dados.campoBusca = $('#campoBusca').val()
        atualizar()
    })
})

function atualizar() {
    raiz.$refs.componente.atual = 1
    raiz.this && this.$refs && this.$refs.componente && this.$refs.componente.buscar ? this.$refs.componente.buscar() : null
}
