<template>
    <div id="componenteRelatorioSintetico">
        <preload v-show="preload"></preload>
        <FiltroListagem
            class="mt-2 mybp-filtros-compactos"
            titulo="Filtro"
            :desabilitado="preload"
            @submit="geraRealatorio"
        >
            <template #filtros>
                <div class="col-12 col-md-4" v-if="temFilial && opcoesLotacao.length > 1">
                    <div class="form-group mybp-filtro-campo">
                        <label class="mybp-label" for="relatorio-sintetico-lotacao">Lotação</label>
                        <div class="mybp-combobox-wrap">
                            <combobox-auto-complete
                                ref="comboLotacao"
                                instance-id="relatorio-sintetico-lotacao"
                                input-id="relatorio-sintetico-lotacao"
                                v-model="form.campo_cnpj"
                                :options="opcoesLotacao"
                                :disabled="preload"
                                placeholder-blur="Selecione a lotação"
                                placeholder-focus="Pesquisar lotação ou CNPJ..."
                                empty-message="Nenhuma lotação encontrada."
                                :max-results="50"
                                @opening="fecharOutrosComboboxes('relatorio-sintetico-lotacao')"
                            />
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="form-group mybp-filtro-campo">
                        <label class="mybp-label" for="relatorio-sintetico-mes">Mês</label>
                        <div class="mybp-combobox-wrap">
                            <combobox-auto-complete
                                ref="comboMes"
                                instance-id="relatorio-sintetico-mes"
                                input-id="relatorio-sintetico-mes"
                                v-model="form.mes"
                                :options="meses"
                                :disabled="preload"
                                placeholder-blur="Selecione o mês"
                                placeholder-focus="Pesquisar mês..."
                                empty-message="Nenhum mês encontrado."
                                :max-results="12"
                                @opening="fecharOutrosComboboxes('relatorio-sintetico-mes')"
                            />
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="form-group mybp-filtro-campo">
                        <label class="mybp-label" for="relatorio-sintetico-ano">Ano</label>
                        <div class="mybp-combobox-wrap">
                            <combobox-auto-complete
                                ref="comboAno"
                                instance-id="relatorio-sintetico-ano"
                                input-id="relatorio-sintetico-ano"
                                v-model="form.ano"
                                :options="anos"
                                :disabled="preload"
                                placeholder-blur="Selecione o ano"
                                placeholder-focus="Pesquisar ano..."
                                empty-message="Nenhum ano encontrado."
                                :max-results="10"
                                @opening="fecharOutrosComboboxes('relatorio-sintetico-ano')"
                            />
                        </div>
                    </div>
                </div>
            </template>

            <template #acoes>
                <button type="submit" class="btn btn-sm btn-primary" :disabled="preload">
                    <i class="fa fa-file-pdf"></i> GERAR RELATÓRIO
                </button>
            </template>
        </FiltroListagem>
    </div>
</template>

<script>
import ComboboxAutoComplete from '../../ComboboxAutoComplete.vue'
import FiltroListagem from '../../ui/FiltroListagem.vue'
import ExportacaoMixin from '../../../mixins/Exportacoes'
import Configuracoes from '../../../mixins/Configuracoes'

export default {
    name: 'RelatorioSintetico',
    components: { ComboboxAutoComplete, FiltroListagem },
    mixins: [ExportacaoMixin, Configuracoes],
    props: {
        listaCnpjs: {
            type: Object,
            default: () => ({})
        }
    },
    data() {
        return {
            hash: String(Math.random()).substr(2),
            URL_ADMIN,
            preload: false,
            selecionaTudo: false,
            form: {
                mes: '',
                ano: '',
                campo_cnpj: ''
            },
            formDefault: null,

            urlPdf: `${URL_ADMIN}/controle-ponto/folha-ponto/relatorio-sintetico/exportacao`
        }
    },
    mounted() {
        this.form.ano = String(moment().year())
        let mes = moment().month()
        if (mes < 10) {
            mes = '0' + mes
        }
        this.form.mes = String(mes)
        this.form.campo_cnpj = this.cnpjMatriz
    },
    computed: {
        cnpjMatriz() {
            const chaves = Object.keys(this.listaCnpjs || {})
            return chaves.find((key) => this.listaCnpjs[key]?.matriz) || chaves[0] || ''
        },
        opcoesLotacao() {
            const opts = []
            Object.keys(this.listaCnpjs || {}).forEach((key) => {
                const item = this.listaCnpjs[key]
                opts.push({
                    value: key,
                    label: `${item.nome_fantasia} - ${item.cnpj}`,
                    meta: item.cnpj
                })
            })
            return opts
        },
        meses() {
            return [
                { label: 'Janeiro', value: '01' },
                { label: 'Fevereiro', value: '02' },
                { label: 'Março', value: '03' },
                { label: 'Abril', value: '04' },
                { label: 'Maio', value: '05' },
                { label: 'Junho', value: '06' },
                { label: 'Julho', value: '07' },
                { label: 'Agosto', value: '08' },
                { label: 'Setembro', value: '09' },
                { label: 'Outubro', value: '10' },
                { label: 'Novembro', value: '11' },
                { label: 'Dezembro', value: '12' }
            ]
        },
        anos() {
            let anos = []
            let ano = moment().year()
            for (let i = 0; i < 2; i++) {
                anos.push({ label: String(ano), value: String(ano) })
                ano--
            }
            return anos
        },
        paramsExport() {
            return this.form
        }
    },
    methods: {
        fecharOutrosComboboxes(ativo) {
            const mapa = {
                'relatorio-sintetico-lotacao': 'comboLotacao',
                'relatorio-sintetico-mes': 'comboMes',
                'relatorio-sintetico-ano': 'comboAno'
            }
            Object.keys(mapa).forEach((id) => {
                if (id === ativo) return
                const ref = this.$refs[mapa[id]]
                if (ref && typeof ref.close === 'function') {
                    ref.close()
                }
            })
        },
        geraRealatorio() {
            if (!this.form.mes || !this.form.ano) {
                if (typeof toastr !== 'undefined') toastr.warning('Selecione o mês e o ano.')
                return
            }
            const params = new URLSearchParams({
                mes: this.form.mes,
                ano: this.form.ano,
                campo_cnpj: this.form.campo_cnpj || this.cnpjMatriz
            })
            const url = `${URL_ADMIN}/controle-ponto/folha-ponto/relatorio-sintetico/exportacao?${params.toString()}`
            window.open(url, '_blank')
        }
    }
}
</script>
