<template>
    <div>
        <div v-if="!preload">
            <FiltroListagem
                class="mt-2 mybp-filtros-compactos"
                :mostrar-limpar-filtros="temFiltrosAtivos"
                :desabilitado="preload"
                @submit="gerarDados"
                @limpar="limparFiltros"
            >
                <template #filtros>
                    <div class="col-12 col-md-4">
                        <div class="form-group mybp-filtro-campo">
                            <label class="mybp-label">Usuário</label>
                            <autocomplete
                                :caminho="caminho_usuario_autocomplete"
                                :valido="form.usuario_id !== ''"
                                v-model="form.autocomplete_label_usuario_modal"
                                placeholder="Digite o nome do usuário"
                                @onblur="resetaCampoUsuario"
                                @onselect="selecionaUsuario"
                            />
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="form-group mybp-filtro-campo">
                            <label class="mybp-label" for="ctrl-usuarios-tipo">Tipo de busca</label>
                            <div class="mybp-combobox-wrap">
                                <combobox-auto-complete
                                    ref="comboFiltroTipo"
                                    input-id="ctrl-usuarios-tipo"
                                    instance-id="ctrl-usuarios-tipo"
                                    :disabled="preload"
                                    :options="opcoesTipo"
                                    placeholder-blur="Selecione"
                                    empty-message="Nenhuma opção encontrada."
                                    :max-results="30"
                                    v-model="form.tipo"
                                />
                            </div>
                        </div>
                    </div>
                    <date-range-filter
                        v-model:enabled="filtroPeriodo"
                        v-model:start-date="dataInicioIso"
                        v-model:end-date="dataFimIso"
                        :disabled="preload"
                        id-suffix="ctrl-usuarios"
                        label="Por período"
                        wrapper-class="col-12 col-md-4 mybp-filtro-periodo"
                        @change="onPeriodoChange"
                    />
                </template>
                <template #acoes>
                    <button class="btn btn-sm btn-success" type="submit" :disabled="preload">
                        <i class="fa fa-search"></i> Buscar
                    </button>
                    <button
                        class="btn btn-sm btn-success"
                        v-if="!preload && dados != null"
                        @click.prevent="divPdf(usuario_nome, tipo)"
                        type="button"
                    >
                        <i class="fa fa-print"></i> Imprimir
                    </button>
                </template>
            </FiltroListagem>
        </div>

        <p class=" mt-2 text-center" v-if="preload">
            <i class="fa fa-spinner fa-pulse"></i> Carregando...
        </p>
        <fieldset v-if="!preload && dados != null">
            <legend>Dados</legend>
            <table class="table" id="tabelaCabecalio" v-show="tabela"
                   style="width: 100%; border-bottom: 2px #0f4c60 double">
                <thead>
                <tr>
                    <th style="font-size: 17pt; font-weight: normal !important; padding-right: 10px; width: 60px">
                        <img
                            src="data:image/png;base64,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"
                            alt="BPSE" title="BPSE" style="height: 70px; margin-top: 0px;">
                        <br>
                    </th>
                    <th style="color: #0f4c60">
                        <h1 style="margin-top: -20px; text-align: center; font-size: 19px">BPSE BUSINESS PARTNERS
                            SERVIÇOS
                            EMPRESARIAIS EIRELI</h1>
                        <p style="font-size: 8pt; text-align: center; margin-top: -10px ">
                            CNPJ: 22.055.835/0001-81 <br>
                            Luminy Plaza, Av. dos Holandeses, 17 - Olho D'agua, São Luís - MA, 65065-180.
                            <br> www.bpse.com.br / E-mail: bpse@bpse.com.br / Fone: (98) 3011-0203</p>
                    </th>
                </tr>
                </thead>
            </table>
            <div class="row" id="print">
                <br>
                <div class="col-12" v-if="tipo === 'curriculos_abertos'">
                    <label><strong>Total: </strong>{{total}}</label><br>
                    <div class="table-responsive" v-show="dados.length > 0">
                        <table class="tabela">
                            <thead>
                            <tr class="bg-default">
                                <td class="text-center">Colaborador</td>
                                <td class="text-center">Status</td>
                                <td class="text-center">Usuário</td>
                                <td class="text-center">Data</td>
                            </tr>
                            </thead>
                            <tbody>
                            <tr v-for="(controle, index) in dados" :key="controle.id || index">
                                <td class="text-center">{{controle.nome}}</td>
                                <td class="text-center">{{controle.lido === true ? 'Lido' : 'Erro'}}</td>
                                <td class="text-center">{{usuario_nome}}</td>
                                <td class="text-center">{{controle.datalido}}</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-12" v-if="tipo === 'curriculos_feedback'">
                    <label><strong>Total: </strong>{{total}}</label><br>
                    <div class="table-responsive" v-show="dados.length > 0">
                        <table class="tabela">
                            <thead>
                            <tr class="bg-default">
                                <td class="text-center">Colaborador</td>
                                <td class="text-center">Status</td>
                                <td class="text-center">Usuário</td>
                                <td class="text-center">Data</td>
                            </tr>
                            </thead>
                            <tbody>
                            <tr v-for="(controle, index) in dados" :key="controle.id || index">
                                <td class="text-center">{{controle.curriculo.nome}}</td>
                                <td class="text-center">{{controle.selecionado === 'sim' ? 'Selecionado' :
                                    'Não Selecionado'}}
                                </td>
                                <td class="text-center">{{usuario_nome}}</td>
                                <td class="text-center">{{controle.updated_at}}</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-12" v-if="tipo === 'admissao'">
                    <label><strong>Total: </strong>{{total}}</label><br>
                    <div class="table-responsive" v-show="dados.length > 0">
                        <table class="tabela">
                            <thead>
                            <tr class="bg-default">
                                <td class="text-center">Colaborador</td>
                                <td class="text-center">Status</td>
                                <td class="text-center">Usuário</td>
                                <td class="text-center">Data</td>
                            </tr>
                            </thead>
                            <tbody>
                            <tr v-for="(controle, index) in dados" :key="controle.id || index">
                                <td class="text-center">{{controle.feedback === null ? '-' :
                                    controle.feedback.curriculo.nome }}
                                </td>
                                <td class="text-center">{{controle.status === 'ADMITIDO' ? 'ADMITIDO' : 'NÃO ADMITIDO'}}
                                </td>
                                <td class="text-center">{{usuario_nome}}</td>
                                <td class="text-center">{{controle.updated_at}}</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-12" v-if="tipo === 'parecer_rh'">
                    <label><strong>Total: </strong>{{total}}</label><br>
                    <div class="table-responsive" v-show="dados.length > 0">
                        <table class="tabela">
                            <thead>
                            <tr class="bg-default">
                                <td class="text-center">Colaborador</td>
                                <td class="text-center">Status</td>
                                <td class="text-center">Usuário</td>
                                <td class="text-center">Data</td>
                            </tr>
                            </thead>
                            <tbody>
                            <tr v-for="(controle, index) in dados" :key="controle.id || index">
                                <td class="text-center">{{controle.feedback_curriculo === null ? '-' :
                                    controle.feedback_curriculo.curriculo.nome }}
                                </td>
                                <td class="text-center">{{controle.parecer_final}}</td>
                                <td class="text-center">{{usuario_nome}}</td>
                                <td class="text-center">{{controle.created_at}}</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-12" v-if="tipo === 'parecer_rota'">
                    <label><strong>Total: </strong>{{total}}</label><br>
                    <div class="table-responsive" v-show="dados.length > 0">
                        <table class="tabela">
                            <thead>
                            <tr class="bg-default">
                                <td class="text-center">Colaborador</td>
                                <td class="text-center">Status</td>
                                <td class="text-center">Usuário</td>
                                <td class="text-center">Data</td>
                            </tr>
                            </thead>
                            <tbody>
                            <tr v-for="(controle, index) in dados" :key="controle.id || index">
                                <td class="text-center">{{controle.feedback_curriculo === null ? '-' :
                                    controle.feedback_curriculo.curriculo.nome }}
                                </td>
                                <td class="text-center">{{controle.rota_tipo}}</td>
                                <td class="text-center">{{usuario_nome}}</td>
                                <td class="text-center">{{controle.created_at}}</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-12" v-if="tipo === 'parecer_tecnica'">
                    <label><strong>Total: </strong>{{total}}</label><br>
                    <div class="table-responsive" v-show="dados.length > 0">
                        <table class="tabela">
                            <thead>
                            <tr class="bg-default">
                                <td class="text-center">Colaborador</td>
                                <td class="text-center">Status</td>
                                <td class="text-center">Usuário</td>
                                <td class="text-center">Data</td>
                            </tr>
                            </thead>
                            <tbody>
                            <tr v-for="(controle, index) in dados" :key="controle.id || index">
                                <td class="text-center">{{controle.feedback_curriculo === null ? '-' :
                                    controle.feedback_curriculo.curriculo.nome }}
                                </td>
                                <td class="text-center">{{controle.resultado_final}}</td>
                                <td class="text-center">{{usuario_nome}}</td>
                                <td class="text-center">{{controle.created_at}}</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-12" v-if="tipo === 'parecer_teste'">
                    <label><strong>Total: </strong>{{total}}</label><br>
                    <div class="table-responsive" v-show="dados.length > 0">
                        <table class="tabela">
                            <thead>
                            <tr class="bg-default">
                                <td class="text-center">Colaborador</td>
                                <td class="text-center">Status</td>
                                <td class="text-center">Usuário</td>
                                <td class="text-center">Data</td>
                            </tr>
                            </thead>
                            <tbody>
                            <tr v-for="(controle, index) in dados" :key="controle.id || index">
                                <td class="text-center">{{controle.feedback_curriculo === null ? '-' :
                                    controle.feedback_curriculo.curriculo.nome }}
                                </td>
                                <td class="text-center">{{controle.parecer_final_teste}}</td>
                                <td class="text-center">{{usuario_nome}}</td>
                                <td class="text-center">{{controle.created_at}}</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-12" v-if="tipo === 'resultado_integrado'">
                    <label><strong>Total: </strong>{{total}}</label><br>
                    <div class="table-responsive" v-show="dados.length > 0">
                        <table class="tabela">
                            <thead>
                            <tr class="bg-default">
                                <td class="text-center">Colaborador</td>
                                <td class="text-center">Status</td>
                                <td class="text-center">Usuário</td>
                                <td class="text-center">Data</td>
                            </tr>
                            </thead>
                            <tbody>
                            <tr v-for="(controle, index) in dados" :key="controle.id || index">
                                <td class="text-center">{{controle.feedback === null ? '-' :
                                    controle.feedback.curriculo.nome }}
                                </td>
                                <td class="text-center">{{'falta colocar'}}</td>
                                <td class="text-center">{{usuario_nome}}</td>
                                <td class="text-center">{{controle.created_at}}</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-12" v-if="tipo === 'treinamentos'">
                    <label><strong>Total: </strong>{{total}}</label><br>
                    <div class="table-responsive" v-show="dados.length > 0">
                        <table class="tabela">
                            <thead>
                            <tr class="bg-default">
                                <td class="text-center">Colaborador</td>
                                <td class="text-center">Status</td>
                                <td class="text-center">Usuário</td>
                                <td class="text-center">Data</td>
                            </tr>
                            </thead>
                            <tbody>
                            <tr v-for="(controle, index) in dados" :key="controle.id || index">
                                <td class="text-center">{{controle.feedback_curriculo === null ? '-' :
                                    controle.feedback_curriculo.curriculo.nome }}
                                </td>
                                <td class="text-center">{{controle.tipo}}</td>
                                <td class="text-center">{{usuario_nome}}</td>
                                <td class="text-center">{{controle.created_at}}</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </fieldset>
    </div>
</template>

<script>
    import ComboboxAutoComplete from '../../ComboboxAutoComplete.vue';
    import DateRangeFilter from '../../DateRangeFilter.vue';
    import FiltroListagem from '../../ui/FiltroListagem.vue';

    export default {
        components: {
            ComboboxAutoComplete,
            DateRangeFilter,
            FiltroListagem,
        },
        data() {
            return {
                hash: String(Math.random()).substr(2),

                preload: false,
                tabela: false,
                filtroPeriodo: false,
                dataInicioIso: '',
                dataFimIso: '',

                form: {
                    tipo: '',
                    usuario_id: '',
                    autocomplete_label_usuario_modal: '',
                    autocomplete_label_usuario_modal_anterior: '',
                    data_inicio: '',
                    data_fim: '',
                },
                formDefault: null,

                dados: null,
                tipo: null,
                usuario_nome: null,
                total: null,

                caminho_usuario_autocomplete: `autocomplete/todos-usuarios-ativos`,

            }
        },
        computed: {
            temFiltrosAtivos() {
                return !!(this.form.tipo || this.form.usuario_id || this.filtroPeriodo);
            },
            opcoesTipo() {
                return [
                    { value: '', label: 'Selecione' },
                    { value: 'curriculos_abertos', label: 'Curriculos Abertos' },
                    { value: 'curriculos_feedback', label: 'Curriculos Feedback' },
                    { value: 'admissao', label: 'Admissao' },
                    { value: 'parecer_rh', label: 'Parecer RH' },
                    { value: 'parecer_rota', label: 'Parecer Rota' },
                    { value: 'parecer_tecnica', label: 'Parecer Tecnica' },
                    { value: 'parecer_teste', label: 'Parecer Teste' },
                    { value: 'resultado_integrado', label: 'Resultado Integrado' },
                    { value: 'treinamentos', label: 'Treinamentos' },
                ];
            },
        },
        mounted() {
            this.formDefault = _.cloneDeep(this.form);
        },
        methods: {
            formatarDataFiltro(valor) {
                const raw = (valor || '').trim();
                if (!raw) return '';
                if (/^\d{2}\/\d{2}\/\d{4}$/.test(raw)) return raw;
                if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) {
                    const [y, m, d] = raw.split('-');
                    return `${d}/${m}/${y}`;
                }
                return raw;
            },
            syncPeriodoForm() {
                if (this.filtroPeriodo && this.dataInicioIso && this.dataFimIso) {
                    this.form.data_inicio = this.formatarDataFiltro(this.dataInicioIso);
                    this.form.data_fim = this.formatarDataFiltro(this.dataFimIso);
                } else {
                    this.form.data_inicio = '';
                    this.form.data_fim = '';
                }
            },
            onPeriodoChange() {
                this.syncPeriodoForm();
            },
            limparFiltros() {
                this.form = _.cloneDeep(this.formDefault);
                this.filtroPeriodo = false;
                this.dataInicioIso = '';
                this.dataFimIso = '';
                this.dados = null;
            },
            selecionaUsuario(obj) {
                this.form.usuario_id = obj.id;
                this.form.autocomplete_label_usuario_modal = obj.label;
                this.form.autocomplete_label_usuario_modal_anterior = obj.label;
            },
            resetaCampoUsuario() {
                if (this.form.autocomplete_label_usuario_modal_anterior !== this.form.autocomplete_label_usuario_modal) {
                    this.form.autocomplete_label_usuario_modal_anterior = '';
                    this.form.autocomplete_label_usuario_modal = '';
                    this.form.usuario_id = '';

                    setTimeout(() => {
                        if (this.form.usuario_id === '') {
                            valida_campo_vazio($('#usuario_modal_' + this.hash), 1);
                            $('#janelaCadastrar #usuario_modal_' + this.hash).focus().trigger('blur');
                            mostraErro('Erro', 'O Campo Usuário não pode ficar vazio');
                        }
                    }, 100);

                }

            },
            async gerarDados() {
                this.syncPeriodoForm();
                this.preload = true;
                try {
                    const res = await axios.post(`${URL_ADMIN}/relatorios/controleusuarios/dados`, this.form);
                    this.dados = res.data.data;
                    this.tipo = res.data.tipo;
                    this.usuario_nome = res.data.usuario_nome;
                    this.total = res.data.total;
                    this.tabela = false;
                } finally {
                    this.preload = false;
                }
            },
            gerarPdf() {
                let link = `${URL_ADMIN}/relatorios/controleusuarios/pdf/${this.form}`;
                open(link, '_blank');
            },
            divPdf(nome, tipo) {
                const escapeHtml = (str) => String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
                this.tabela = true;
                let divContents = $("#print").html();
                let tabela = $("#tabelaCabecalio").html();
                let printWindow = window.open();
                printWindow.document.write(`<html><head><title>controle_de_usuários - ${escapeHtml(nome)} - ${escapeHtml(tipo)} </title>`);
                printWindow.document.write('</head><body>');
                printWindow.document.write(tabela);
                printWindow.document.write(divContents);
                printWindow.document.write('</body></html>');
                printWindow.print();
                printWindow.close();
                this.tabela = false;
            }
        }

    }
</script>

<style scoped>
    .card {
        border: none;
        background: transparent;
    }

    ul.timeline {
        list-style-type: none;
        position: relative;
    }

    ul.timeline:before {
        content: ' ';
        background: #d4d9df;
        display: inline-block;
        position: absolute;
        left: 29px;
        width: 2px;
        height: 100%;
        z-index: 400;
    }

    ul.timeline > li {
        margin: 20px 0;
        padding-left: 20px;
    }

    ul.timeline > li:before {
        content: ' ';
        background: white;
        display: inline-block;
        position: absolute;
        border-radius: 50%;
        border: 3px solid #184056;
        left: 20px;
        width: 20px;
        height: 20px;
        z-index: 400;
    }

    .trackind {
        padding: .5rem .8rem;
        background-color: #f4f4f4;
        border-radius: .5rem;
    }
</style>
