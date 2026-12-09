<template>
    <div :id="hash">
        <modal ref="modalAssociar" id="janelaAssociar" :titulo="janelaAssociar" :fechar="!preload" :size="90">
            <template v-slot:conteudo>
                <vincula-avaliador :obj="avaliacaoSelecionada" v-if="abrirAssociar"></vincula-avaliador>
            </template>
        </modal>

        <modal
            ref="modalReabrir"
            id="janelaReabrirAvaliacao"
            :titulo="tituloReabrir"
            :fechar="!preloadReabrir"
            :mostrar-botao-fechar-no-rodape="false"
            size="m"
        >
            <template v-slot:conteudo>
                <preload v-show="preloadReabrir"></preload>
                <div v-if="!preloadReabrir && avaliacaoReabrir">
                    <div class="alert alert-info mb-3">
                        Reabertura/prorrogação de <strong>{{ avaliacaoReabrir.titulo }}</strong>.
                        O status voltará para <strong>Aberta</strong> e o histórico será registrado.
                    </div>
                    <div class="form-group">
                        <date-picker formsm label="Nova data fim *" v-model="formReabrir.data_fim_prazo"></date-picker>
                    </div>
                    <div class="form-group">
                        <label>Motivo *</label>
                        <textarea
                            v-model="formReabrir.motivo"
                            class="form-control form-control-sm"
                            rows="4"
                            maxlength="2000"
                            placeholder="Descreva o motivo da reabertura/prorrogação (mín. 10 caracteres)"
                        ></textarea>
                    </div>
                </div>
            </template>
            <template v-slot:rodape>
                <button type="button" class="btn btn-sm btn-secondary" :disabled="preloadReabrir" @click="fecharModalReabrir">Cancelar</button>
                <button type="button" class="btn btn-sm btn-primary" :disabled="preloadReabrir" @click="salvarReabrir">
                    <i class="fa fa-save"></i> Reabrir / Prorrogar
                </button>
            </template>
        </modal>

        <modal ref="modalHistoricoProrrogacao" id="janelaHistoricoProrrogacao" :titulo="tituloHistorico" :fechar="!preloadHistorico" size="g">
            <template v-slot:conteudo>
                <preload v-show="preloadHistorico"></preload>
                <div v-if="!preloadHistorico">
                    <div v-if="!historicoProrrogacoes.length" class="alert alert-secondary mb-0">Nenhuma prorrogação registrada.</div>
                    <div v-else class="table-responsive">
                        <table class="table table-bordered table-sm bg-white mb-0">
                            <thead>
                                <tr class="bg-default">
                                    <th>Quando</th>
                                    <th>Quem</th>
                                    <th>Status</th>
                                    <th>Prazo anterior</th>
                                    <th>Novo prazo</th>
                                    <th>Motivo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in historicoProrrogacoes" :key="item.id">
                                    <td>{{ item.created_at_br || item.created_at }}</td>
                                    <td>{{ (item.user && item.user.nome) || (item.User && item.User.nome) || '—' }}</td>
                                    <td>{{ item.status_anterior }} → {{ item.status_novo }}</td>
                                    <td>{{ item.data_fim_prazo_anterior_br || '—' }}</td>
                                    <td>{{ item.data_fim_prazo_nova_br || '—' }}</td>
                                    <td>{{ item.motivo }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </template>
        </modal>

        <modal ref="modalCadastrar" id="janelaCadastrar" :titulo="titulo_janela" :fechar="!preload" size="g">
            <template v-slot:conteudo>
                <preload v-show="preload"></preload>
                <div v-if="!preload && !cadastrado">
                    <fieldset>
                        <legend>Informações</legend>
                        <div class="row">
                            <div class="col-12">
                                <div class="form-group">
                                    <label>Título</label>
                                    <input
                                        v-model="form.titulo"
                                        class="form-control form-control-sm validacampo"
                                        type="text"
                                        placeholder="Informe o titulo da avaliação"
                                        @keyup.prevent="valida_campo_vazio($event.target, 1)"
                                        @blur.prevent="valida_campo_vazio($event.target, 1)"
                                    />
                                </div>
                            </div>
                            <div class="col-lg-4">
                                <div class="form-group">
                                    <label>Tipo de avaliação</label>
                                    <select
                                        class="form-control form-control-sm validacampo"
                                        v-model="form.avaliacao_tipo_id"
                                        @change.prevent="valida_campo_vazio($event.target, 1)"
                                        @blur.prevent="valida_campo_vazio($event.target, 1)"
                                    >
                                        <option value="">Selecione ...</option>
                                        <option v-for="item in lista_avaliacoes_tipos" :value="item.id" :key="item.id">
                                            {{ item.nome }}
                                        </option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-4">
                                <date-picker formsm label="Data Iníco" v-model="form.data_inicio_prazo"></date-picker>
                            </div>
                            <div class="col-lg-4">
                                <date-picker formsm label="Data Fim" v-model="form.data_fim_prazo"></date-picker>
                            </div>
                            <div class="col-lg-3">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select
                                        class="form-control form-control-sm validacampo"
                                        v-model="form.status"
                                        :disabled="statusEncerradaBloqueada"
                                        @change.prevent="valida_campo_vazio($event.target, 1)"
                                        @blur.prevent="valida_campo_vazio($event.target, 1)"
                                    >
                                        <option value="">Selecione ...</option>
                                        <option v-for="(item, index) in lista_status" :key="index" :value="item">{{ item }}</option>
                                    </select>
                                    <small v-if="statusEncerradaBloqueada" class="form-text text-muted">
                                        Avaliação encerrada: use <strong>Reabrir / Prorrogar</strong> para voltar a Aberta.
                                    </small>
                                </div>
                            </div>
                            <div class="col-lg-3">
                                <div class="form-group">
                                    <label>Auto Avaliação</label>
                                    <select
                                        class="form-control form-control-sm"
                                        v-model="form.auto_avaliacao"
                                        @change="valida_campo_vazio($event.target, 1)"
                                        @blur="valida_campo_vazio($event.target, 1)"
                                    >
                                        <option :value="true">Sim</option>
                                        <option :value="false">Não</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-lg-3">
                                <div class="form-group">
                                    <label>Ativo</label>
                                    <select
                                        class="form-control form-control-sm"
                                        v-model="form.ativo"
                                        @change="valida_campo_vazio($event.target, 1)"
                                        @blur="valida_campo_vazio($event.target, 1)"
                                    >
                                        <option value="">Selecione</option>
                                        <option :value="true">Sim</option>
                                        <option :value="false">Não</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-lg-3">
                                <div class="form-group">
                                    <label>Ano Avaliação</label>
                                    <input
                                        v-model="form.ano_avaliacao"
                                        class="form-control form-control-sm validacampo"
                                        type="number"
                                        placeholder="Ano Avaliação"
                                        v-mascara:ano
                                        @keyup.prevent="valida_campo_vazio($event.target, 4)"
                                        @blur.prevent="valida_campo_vazio($event.target, 4)"
                                    />
                                </div>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Fluxo</legend>
                        <div class="alert alert-info">Se Auto Avaliação estiver marcado como sim ocupara a primeira ordem do fluxo</div>
                        <div class="form-group">
                            <label>Mostrar notas das etapas anteriores para o Avaliador Final</label>
                            <select
                                class="form-control form-control-sm"
                                v-model="form.mostrar_notas_avaliador_final"
                                @change="valida_campo_vazio($event.target, 1)"
                                @blur="valida_campo_vazio($event.target, 1)"
                            >
                                <option :value="true">Sim</option>
                                <option :value="false">Não</option>
                            </select>
                        </div>
                        <div class="alert alert-secondary mb-0">
                            Quando habilitado, o avaliador final visualizará a nota da autoavaliação (se existir) e as notas dos avaliadores anteriores no momento de preencher sua etapa.
                        </div>

                        <div class="form-group">
                            <label>Tipo de avaliador</label>
                            <select
                                class="form-control form-control-sm validacampo"
                                v-model="selecionatipoavaliador"
                                @change="addTipoAvaliadorFluxo($event.target.value)"
                            >
                                <option value="">Selecione ...</option>
                                <option v-for="item in lista_tipos_avaliadores" :value="`${item.id}|${item.label}`" :key="item.id">
                                    {{ item.label }}
                                </option>
                            </select>
                        </div>

                        <div class="my-custom-list" v-if="form.auto_avaliacao">
                            <div class="sortable-item" style="cursor: default">
                                <div class="handle">1 - Auto Avaliação</div>
                            </div>
                        </div>

                        <draggable
                            :model-value="form.fluxo"
                            item-key="id"
                            v-bind="getOptions"
                            class="my-custom-list"
                            @update:model-value="form.fluxo = $event"
                            @change="atualizarPrincipal"
                        >
                            <template #item="{ element: item, index: key }">
                                <div :class="{ 'sortable-item': true, dragging: itemIsDragging === item.id }">
                                    <div class="handle">
                                        <!--                                    <i class="fas fa-grip-vertical"></i> -->
                                        {{ form.auto_avaliacao ? key + 2 : key + 1 }} - {{ item.label }}
                                        <span class="badge badge-info" v-if="key === form.fluxo.length - 1"> <i class="fa fa-user"></i> Avaliador Final </span>
                                    </div>
                                    <div class="delete-icon">
                                        <i class="fa fa-trash" @click.prevent="rmTipoAvaliadorFluxo(item)"></i>
                                    </div>
                                </div>
                            </template>
                        </draggable>
                    </fieldset>
                </div>
            </template>
            <template v-slot:rodape>
                <button type="button" class="btn btn-sm mr-1 btn-primary" v-show="editando && !preload" @click="alterar()">Alterar</button>
                <button
                    type="button"
                    class="btn btn-sm mr-1 btn-primary"
                    v-if="lista_avaliacoes_tipos.length > 0"
                    v-show="!editando && !preload"
                    @click="cadastrar()"
                >
                    Cadastrar
                </button>
            </template>
        </modal>

        <!-- Filtro -->
        <fieldset>
            <legend>Filtro</legend>
            <form class="row" @submit.prevent="$refs.componente && $refs.componente.buscar ? $refs.componente.buscar() : null">
                <div class="col-12 col-md-4">
                    <div class="form-group">
                        <label>Buscar</label>
                        <input
                            type="text"
                            placeholder="Buscar por título"
                            autocomplete="off"
                            class="form-control form-control-sm"
                            :disabled="controle.carregando"
                            v-model="controle.dados.campoBusca"
                        />
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="form-group">
                        <label>Ano Avaliação</label>
                        <select
                            class="form-control form-control-sm"
                            @change.prevent="atualizar(); controle.dados.tipo_avaliacao = ''; controle.dados.status = ''"
                            v-model="controle.dados.ano_avaliacao"
                        >
                            <option value="">Sem filtro</option>
                            <option v-for="(item, key) in listaKeysAvaliacaoPorAnoOrdenado" :key="item || key" :value="item">
                                {{ item }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="form-group">
                        <label>Tipo Avaliação</label>
                        <select
                            class="form-control form-control-sm"
                            @change.prevent="atualizar(); controle.dados.status = ''"
                            v-model="controle.dados.tipo_avaliacao"
                        >
                            <option value="">Sem filtro</option>
                            <option v-for="(item, key) in groupAvaliacaoAno" :key="item.avaliacao_tipo_id || key" :value="item.avaliacao_tipo_id">
                                {{ item.avaliacao_tipo }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="form-group">
                        <label>Status</label>
                        <select class="form-control form-control-sm" @change.prevent="atualizar()" v-model="controle.dados.status">
                            <option value="">Sem filtro</option>
                            <option v-for="(item, key) in lista_status_filtro" :key="item || key" :value="item">
                                {{ item === 'Prorrogada' ? 'Prorrogadas' : item }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="form-group">
                        <label>Andamento</label>
                        <select class="form-control form-control-sm" @change.prevent="atualizar()" v-model="controle.dados.andamento">
                            <option value="">Sem filtro</option>
                            <option v-for="(label, value) in lista_andamento_filtro" :key="value" :value="value">
                                {{ label }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="col-12 col-md-12">
                    <button type="button" class="btn btn-sm mr-1 btn-success" :disabled="controle.carregando" @click="atualizar">
                        <i :class="controle.carregando ? 'fa fa-sync fa-spin' : 'fa fa-sync'"></i>
                        Atualizar
                    </button>

                    <button type="button" class="btn btn-sm mr-1 btn-primary" :disabled="controle.carregando" @click="formNovo">
                        <i class="fa fa-plus"></i> Cadastrar
                    </button>

                    <button type="button" class="btn btn-sm mr-1 btn-info" :disabled="controle.carregando || exportando" @click="exportar">
                        <i :class="exportando ? 'fa fa-sync fa-spin' : 'fa fa-file-excel'"></i>
                        {{ exportando ? 'Exportando...' : 'Exportar Excel' }}
                    </button>
                </div>
            </form>
        </fieldset>

        <div id="conteudo">
            <p class="mt-2 text-center" v-if="controle.carregando">
                <preload></preload>
            </p>

            <div class="alert alert-warning text-center" v-show="!controle.carregando && lista.length === 0">
                <i class="fa fa-exclamation-triangle"></i> Nenhum Registro Encontrado
            </div>

            <div v-show="!controle.carregando && lista.length > 0" class="table-responsive">
                <table class="table table-bordered bg-white">
                    <thead>
                        <tr class="bg-default">
                            <td class="text-center">Ano</td>
                            <td class="text-center">Título</td>
                            <td class="text-center">Tipo Avaliação</td>
                            <td class="text-center">Período</td>
                            <td class="text-center">Progresso</td>
                            <td class="text-center">Status</td>
                            <td class="text-center">Ativo</td>
                            <td class="text-center">Ação</td>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item, index) in lista" :key="index">
                            <td class="text-center">{{ item.ano_avaliacao }}</td>
                            <td class="text-center">{{ item.titulo }}</td>
                            <td class="text-center">{{ item.avaliacao_tipo.nome }}</td>
                            <td class="text-center align-middle">
                                <span class="avaliacao-periodo" :title="rotuloPeriodoAvaliacao(item)">
                                    <span class="avaliacao-periodo__data">{{ item.data_inicio_prazo || '—' }}</span>
                                    <span class="avaliacao-periodo__sep" aria-hidden="true">→</span>
                                    <span class="avaliacao-periodo__data">{{ dataFimExibida(item) }}</span>
                                </span>
                            </td>
                            <td class="align-middle">
                                <div class="avaliacao-progresso" :title="rotuloProgressoAvaliacao(item)">
                                    <div class="avaliacao-progresso__topo">
                                        <span>
                                            <strong>{{ qtd(item.associados_count) }}</strong>
                                            {{ palavraQtd(item.associados_count, 'associado', 'associados') }}
                                        </span>
                                        <span>
                                            <strong>{{ qtd(item.avaliadores_count) }}</strong>
                                            {{ palavraQtd(item.avaliadores_count, 'avaliador', 'avaliadores') }}
                                        </span>
                                    </div>
                                    <div
                                        class="progress avaliacao-progresso__barra"
                                        role="progressbar"
                                        :aria-valuenow="pctAvaliacao(item)"
                                        aria-valuemin="0"
                                        aria-valuemax="100"
                                        aria-label="Respostas dos avaliadores"
                                        :aria-valuetext="textoValorProgresso(item)"
                                    >
                                        <div
                                            class="progress-bar"
                                            :class="classeBarraAvaliacao(item)"
                                            :style="{ width: pctAvaliacao(item) + '%', minWidth: pctAvaliacao(item) > 0 ? '4px' : '0' }"
                                        ></div>
                                    </div>
                                    <div class="avaliacao-progresso__rodape">
                                        <span v-if="qtd(item.avaliadores_count) === 0" class="text-muted">Sem avaliadores</span>
                                        <span v-else>
                                            <strong>{{ qtd(item.avaliados_count) }}</strong>
                                            {{ qtd(item.avaliados_count) === 1 ? 'avaliou' : 'avaliaram' }}
                                        </span>
                                        <span v-if="qtd(item.pendentes_count) > 0" class="badge badge-warning">
                                            {{ qtd(item.pendentes_count) }} {{ palavraQtd(item.pendentes_count, 'falta', 'faltam') }}
                                        </span>
                                        <span v-else-if="avaliacaoConcluida(item)" class="badge badge-success">Concluído</span>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <div>{{ item.status }}</div>
                                <span
                                    v-if="item.prorrogacoes_count > 0"
                                    class="badge badge-warning mt-1"
                                    :title="tituloBadgeProrrogacao(item)"
                                    style="cursor: pointer"
                                    @click="abrirHistoricoProrrogacoes(item)"
                                >
                                    Prorrogada ({{ item.prorrogacoes_count }})
                                </span>
                            </td>
                            <td class="text-center">
                                <bt-ativo :rota="`cadastro/avaliacoes/avaliacao/${item.id}/ativa-desativa`" :model="item"></bt-ativo>
                            </td>
                            <td class="text-center">
                                <div class="dropdown" :class="{ show: isDropdownOpen(item.id) }">
                                    <a
                                        class="btn btn-secondary dropdown-toggle"
                                        href="#"
                                        role="button"
                                        id="dropdownMenuLink"
                                        aria-haspopup="true"
                                        :aria-expanded="isDropdownOpen(item.id) ? 'true' : 'false'"
                                        @click.prevent.stop="toggleDropdown(item.id)"
                                    >
                                        <i class="fas fa-ellipsis-v"></i>
                                    </a>

                                    <div
                                        class="dropdown-menu dropdown-menu-custom dropdown-menu-right"
                                        :class="{ show: isDropdownOpen(item.id) }"
                                        aria-labelledby="dropdownMenuLink"
                                        @click="fecharDropdown"
                                    >
                                        <a class="dropdown-item" href="javascript://" title="Editar" @click="alterarForm(item)"> Editar </a>

                                        <a class="dropdown-item" href="javascript://" title="Associar avaliadores" @click="associar(item)">
                                            Associar avaliadores
                                        </a>

                                        <a
                                            v-if="podeReabrir(item)"
                                            class="dropdown-item"
                                            href="javascript://"
                                            title="Reabrir / Prorrogar"
                                            @click="abrirReabrir(item)"
                                        >
                                            Reabrir / Prorrogar
                                        </a>

                                        <a
                                            v-if="item.prorrogacoes_count > 0"
                                            class="dropdown-item"
                                            href="javascript://"
                                            title="Histórico de prorrogações"
                                            @click="abrirHistoricoProrrogacoes(item)"
                                        >
                                            Histórico de prorrogações
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <controle-paginacao
                class="d-flex justify-content-center"
                id="controle"
                ref="componente"
                :url="urlPaginacao"
                :por-pagina="qntPag"
                :dados="controle.dados"
                v-on:carregou="carregou"
                v-on:carregando="carregando"
            ></controle-paginacao>
        </div>
    </div>
</template>

<script>
import controlePaginacao from '../../../ControlePaginacao'
import modal from '../../../Modal'
import DatePicker from '../../../DatePicker'
import vinculaAvaliador from './vinculaAvaliador'
import validacoes from '../../../../mixins/Validacoes'
import vuedraggable from 'vuedraggable'

export default {
    components: {
        modal,
        controlePaginacao,
        DatePicker,
        vinculaAvaliador,
        draggable: vuedraggable
    },
    mixins: [validacoes],
    props: {
        tipoPj: {
            type: Boolean,
            required: false,
            default: false
        },
        qntPag: {
            type: Number,
            required: false,
            default: 20
        },
        filtro: {
            type: Boolean,
            required: false,
            default: true
        },
        modal: {
            type: String,
            required: false,
            default: ''
        }
    },
    mounted() {
        this.atualizar()
        this.formDefault = _.cloneDeep(this.form)
        this.form.ano_avaliacao = new Date().getFullYear()
        document.addEventListener('click', this.onClickOutside)
    },

    beforeUnmount() {
        document.removeEventListener('click', this.onClickOutside)
    },
    data() {
        return {
            hash: String(Math.random()).substr(2),
            titulo_janela: 'Montagem da Avaliação',
            janelaAssociar: '',
            preload: false,
            preloadReabrir: false,
            preloadHistorico: false,
            editando: false,
            statusOriginalEncerrada: false,
            cadastrado: false,
            abrirAssociar: false,
            exportando: false,
            dropdownAbertoKey: null,
            avaliacaoReabrir: null,
            tituloReabrir: 'Reabrir / Prorrogar avaliação',
            tituloHistorico: 'Histórico de prorrogações',
            formReabrir: {
                motivo: '',
                data_fim_prazo: ''
            },
            historicoProrrogacoes: [],

            form: {
                titulo: '',
                ano_avaliacao: '',
                data_inicio_prazo: '',
                data_fim_prazo: '',
                status: '',
                ativo: true,
                auto_avaliacao: true,
                mostrar_notas_avaliador_final: false,
                avaliacao_tipo_id: '',
                fluxo: [],
                tipo_pj: this.tipoPj
            },

            formDefault: null,

            lista: [],
            lista_avaliacoes_tipos: [],
            lista_status: [],
            lista_status_filtro: [],
            lista_andamento_filtro: {},
            lista_avaliacoes_por_ano: [],

            lista_tipos_avaliadores: [],
            selecionatipoavaliador: '',

            avaliacaoSelecionada: null,

            itemIsDragging: null,

            urlPaginacao: `${URL_ADMIN}/cadastro/avaliacoes/avaliacao/atualizar`,
            controle: {
                carregando: false,
                dados: {
                    campoBusca: '',
                    ano_avaliacao: '',
                    tipo_avaliacao: '',
                    status: '',
                    andamento: '',
                    tipo_pj: this.tipoPj
                }
            }
        }
    },
    computed: {
        listaKeysAvaliacaoPorAnoOrdenado() {
            return Object.keys(this.lista_avaliacoes_por_ano).sort((a, b) => b - a)
        },
        groupAvaliacaoAno() {
            let group = _.groupBy(this.lista_avaliacoes_por_ano[this.controle.dados.ano_avaliacao], 'avaliacao_tipo_id')

            let array = []
            for (let key in group) {
                array.push({
                    avaliacao_tipo_id: key,
                    avaliacao_tipo: group[key][0].avaliacao_tipo.nome
                })
            }
            return array
        },
        getOptions() {
            return {
                animation: 150, // Duração da animação de reordenação em milissegundos
                group: 'items', // Define um grupo para permitir arrastar e soltar entre várias listas
                onStart: (event) => {
                    this.itemIsDragging = event.item.id // Define o item atual como arrastando
                },
                onEnd: () => {
                    this.itemIsDragging = null // Define o item arrastando como null quando o arrastar termina
                }
            }
        },
        statusEncerradaBloqueada() {
            return this.editando && this.statusOriginalEncerrada
        }
    },
    watch: {
        fluxo: {
            handler() {
                this.atualizarPrincipal()
            },
            deep: true // Isso garante que o watcher reaja a mudanças dentro dos objetos do array
        }
    },
    methods: {
        abrirModalCadastrar() {
            if (this.$refs && this.$refs.modalCadastrar && typeof this.$refs.modalCadastrar.abrirModal === 'function') {
                this.$refs.modalCadastrar.abrirModal()
            }
        },
        abrirModalAssociar() {
            if (this.$refs && this.$refs.modalAssociar && typeof this.$refs.modalAssociar.abrirModal === 'function') {
                this.$refs.modalAssociar.abrirModal()
            }
        },
        fecharModalCadastrar() {
            if (this.$refs && this.$refs.modalCadastrar && typeof this.$refs.modalCadastrar.fecharModal === 'function') {
                this.$refs.modalCadastrar.fecharModal()
            }
        },
        toggleDropdown(id) {
            if (!id) return
            const key = `aval:${id}`
            this.dropdownAbertoKey = this.dropdownAbertoKey === key ? null : key
        },
        isDropdownOpen(id) {
            return this.dropdownAbertoKey === `aval:${id}`
        },
        fecharDropdown() {
            this.dropdownAbertoKey = null
        },
        onClickOutside(event) {
            if (event && event.target && event.target.closest && event.target.closest('.dropdown')) {
                return
            }
            this.dropdownAbertoKey = null
        },
        associar(obj) {
            this.abrirAssociar = false
            this.janelaAssociar = `Associar avaliadores para avaliação - ${obj.titulo}`
            this.avaliacaoSelecionada = obj
            setTimeout(() => {
                this.abrirAssociar = true
            }, 300)
            this.abrirModalAssociar()
        },
        podeReabrir(item) {
            return item && (item.status === 'Encerrada' || item.status === 'Aguardando Inicio')
        },
        qtd(valor) {
            return Number(valor) || 0
        },
        palavraQtd(valor, singular, plural) {
            return this.qtd(valor) === 1 ? singular : plural
        },
        pctAvaliacao(item) {
            const feitos = this.qtd(item && item.avaliados_count)
            const total = this.qtd(item && item.avaliadores_count)
            if (total <= 0) return 0
            return Math.min(100, Math.round((feitos / total) * 100))
        },
        avaliacaoConcluida(item) {
            const total = this.qtd(item && item.avaliadores_count)
            return total > 0 && this.qtd(item.avaliados_count) >= total && this.qtd(item.pendentes_count) === 0
        },
        classeBarraAvaliacao(item) {
            const total = this.qtd(item && item.avaliadores_count)
            if (total <= 0) return 'bg-secondary'
            const pct = this.pctAvaliacao(item)
            if (this.avaliacaoConcluida(item)) return 'bg-success'
            if (pct >= 50) return 'bg-info'
            if (pct > 0) return 'bg-warning'
            return 'bg-secondary'
        },
        textoValorProgresso(item) {
            const total = this.qtd(item && item.avaliadores_count)
            const feitos = this.qtd(item && item.avaliados_count)
            if (total === 0) return 'Sem avaliadores'
            return `${feitos} de ${total}`
        },
        rotuloProgressoAvaliacao(item) {
            const associados = this.qtd(item && item.associados_count)
            const avaliadores = this.qtd(item && item.avaliadores_count)
            const avaliados = this.qtd(item && item.avaliados_count)
            const pendentes = this.qtd(item && item.pendentes_count)
            const base = `${associados} ${this.palavraQtd(associados, 'associado', 'associados')}, ${avaliadores} ${this.palavraQtd(avaliadores, 'avaliador', 'avaliadores')}`
            if (avaliadores === 0) {
                return `${base}. Sem avaliadores.`
            }
            const feitos = `${avaliados} ${avaliados === 1 ? 'avaliou' : 'avaliaram'}`
            const faltam = `${pendentes} ${this.palavraQtd(pendentes, 'falta', 'faltam')}`
            return `${base}. ${feitos}, ${faltam}.`
        },
        dataFimExibida(item) {
            const ultima = item.ultima_prorrogacao || item.UltimaProrrogacao
            if (ultima && (ultima.data_fim_prazo_nova_br || ultima.data_fim_prazo_nova)) {
                return ultima.data_fim_prazo_nova_br || ultima.data_fim_prazo_nova
            }
            return item.data_fim_prazo || '—'
        },
        rotuloPeriodoAvaliacao(item) {
            const inicio = (item && item.data_inicio_prazo) || '—'
            const fim = this.dataFimExibida(item)
            const prorrogacoes = this.qtd(item && item.prorrogacoes_count)
            if (prorrogacoes > 0) {
                return `Início ${inicio} · Fim ${fim} (prorrogada ${prorrogacoes}x)`
            }
            return `Início ${inicio} · Fim ${fim}`
        },
        tituloBadgeProrrogacao(item) {
            const ultima = item.ultima_prorrogacao || item.UltimaProrrogacao
            if (!ultima) {
                return `${item.prorrogacoes_count} prorrogação(ões)`
            }
            const quem = (ultima.user && ultima.user.nome) || (ultima.User && ultima.User.nome) || '—'
            return `Última: ${ultima.created_at_br || ''} por ${quem}`
        },
        abrirReabrir(item) {
            this.avaliacaoReabrir = item
            this.tituloReabrir = `Reabrir / Prorrogar — ${item.titulo}`
            this.formReabrir = {
                motivo: '',
                data_fim_prazo: ''
            }
            this.preloadReabrir = false
            this.$nextTick(() => {
                if (this.$refs.modalReabrir && typeof this.$refs.modalReabrir.abrirModal === 'function') {
                    this.$refs.modalReabrir.abrirModal()
                }
            })
        },
        fecharModalReabrir() {
            if (this.$refs.modalReabrir && typeof this.$refs.modalReabrir.fecharModal === 'function') {
                this.$refs.modalReabrir.fecharModal()
            }
        },
        salvarReabrir() {
            if (!this.avaliacaoReabrir) {
                return
            }
            if (!this.formReabrir.data_fim_prazo) {
                mostraErro('', 'Informe a nova data fim.')
                return
            }
            if (!this.formReabrir.motivo || String(this.formReabrir.motivo).trim().length < 10) {
                mostraErro('', 'Informe o motivo com pelo menos 10 caracteres.')
                return
            }

            this.preloadReabrir = true
            axios
                .post(`${URL_ADMIN}/cadastro/avaliacoes/avaliacao/${this.avaliacaoReabrir.id}/reabrir`, this.formReabrir)
                .then((res) => {
                    mostraSucesso('', (res.data && res.data.msg) || 'Avaliação reaberta/prorrogada com sucesso')
                    this.fecharModalReabrir()
                    this.atualizar()
                })
                .catch((error) => {
                    const msg = error?.response?.data?.msg || 'Não foi possível reabrir a avaliação.'
                    mostraErro('', msg)
                })
                .finally(() => {
                    this.preloadReabrir = false
                })
        },
        abrirHistoricoProrrogacoes(item) {
            this.tituloHistorico = `Prorrogações — ${item.titulo}`
            this.historicoProrrogacoes = []
            this.preloadHistorico = true
            this.$nextTick(() => {
                if (this.$refs.modalHistoricoProrrogacao && typeof this.$refs.modalHistoricoProrrogacao.abrirModal === 'function') {
                    this.$refs.modalHistoricoProrrogacao.abrirModal()
                }
            })
            axios
                .get(`${URL_ADMIN}/cadastro/avaliacoes/avaliacao/${item.id}/prorrogacoes`)
                .then((res) => {
                    this.historicoProrrogacoes = (res.data && res.data.itens) || []
                })
                .catch(() => {
                    mostraErro('', 'Não foi possível carregar o histórico.')
                })
                .finally(() => {
                    this.preloadHistorico = false
                })
        },
        formNovo() {
            this.form = _.cloneDeep(this.formDefault) //copia
            this.titulo_janela = 'Montagem da Avaliação'
            this.editando = false
            this.statusOriginalEncerrada = false
            this.cadastrado = false
            this.preload = false
            this.form.ano_avaliacao = new Date().getFullYear()
            formReset()
            setupCampo()
            this.abrirModalCadastrar()
        },

        cadastrar() {
            this.validaBlur()
            let countErro = document.querySelectorAll('.is-invalid').length
            if (countErro > 0) {
                toastr.error('Verifique os campos', 'Atenção!')
                return false
            }
            this.preload = true
            axios
                .post(`${URL_ADMIN}/cadastro/avaliacoes/avaliacao`, this.form)
                .then((res) => {
                    if (res.status === 201) {
                        this.fecharModalCadastrar()
                        mostraSucesso('', 'Avaliação cadastrada com sucesso')
                        this.cadastrado = true
                        this.preload = false
                        this.atualizar()
                    }
                })
                .catch((error) => {
                    this.cadastrado = false
                    this.preload = false
                })
        },

        alterarForm(avaliacao) {
            this.cadastrado = false
            this.editando = true
            this.statusOriginalEncerrada = avaliacao && avaliacao.status === 'Encerrada'
            this.titulo_janela = `Alterando Avaliação ${avaliacao.id}`
            this.preload = true

            this.form = _.cloneDeep(this.formDefault) //copia
            formReset()

            this.abrirModalCadastrar()

            axios
                .get(`${URL_ADMIN}/cadastro/avaliacoes/avaliacao/${avaliacao.id}/editar`)
                .then((response) => {
                    Object.assign(this.form, response.data)
                    this.editando = true
                    this.statusOriginalEncerrada = response.data.status === 'Encerrada'
                    setupCampo()
                    this.preload = false
                })
                .catch((error) => (this.preloadAjax = false))
        },

        alterar() {
            formReset()
            this.validaBlur()
            if (this.form.fluxo.length === 0) {
                mostraErro('', 'Informe o fluxo da avaliação')
                return false
            }
            let countErro = document.querySelectorAll('.is-invalid').length
            if (countErro > 0) {
                mostraErro('', 'Verifique os campos')
                return false
            }
            this.preload = true

            axios
                .put(`${URL_ADMIN}/cadastro/avaliacoes/avaliacao/${this.form.id}`, this.form)
                .then((response) => {
                    this.fecharModalCadastrar()
                    mostraSucesso('', 'Avaliação alterada com sucesso')
                    this.preload = false
                    this.atualizado = true
                    this.atualizar()
                })
                .catch((error) => {
                    const msg = error?.response?.data?.msg || 'Não foi possível alterar a avaliação.'
                    mostraErro('', msg)
                    this.preload = false
                })
        },

        addTipoAvaliadorFluxo(obj) {
            const [id, label] = obj.split('|')

            if (id !== '') {
                const objFluxo = {
                    id: +id,
                    label,
                    principal: false
                }

                const existingIndex = this.form.fluxo.findIndex((item) => item.id === objFluxo.id)

                if (existingIndex === -1) {
                    this.form.fluxo.push(objFluxo)
                } else {
                    mostraErro('', `Tipo avaliador ${label} já existe na lista`)
                }
            }
            this.atualizarPrincipal()
            this.selecionatipoavaliador = ''
        },

        rmTipoAvaliadorFluxo(item) {
            const index = this.form.fluxo.indexOf(item)
            if (index !== -1) {
                this.form.fluxo.splice(index, 1)
            }
            this.atualizarPrincipal()
        },

        atualizarPrincipal() {
            // Primeiro, definir todos os itens como 'principal: false'
            this.form.fluxo.forEach((item) => {
                item.principal = false
            })

            // Então, definir o último item como 'principal: true'
            if (this.form.fluxo.length > 0) {
                this.form.fluxo[this.form.fluxo.length - 1].principal = true
            }
        },

        carregou(dados) {
            this.lista = dados.itens
            this.lista_avaliacoes_tipos = dados.avaliacoes_tipos
            this.lista_tipos_avaliadores = dados.lista_tipos_avaliadores

            this.lista_avaliacoes_por_ano = dados.lista_avaliacoes_por_ano
            this.lista_status = dados.lista_status
            this.lista_status_filtro = dados.lista_status_filtro || [...(dados.lista_status || []), 'Prorrogada']
            this.lista_andamento_filtro = dados.lista_andamento_filtro || {
                ja_teve_avaliacao: 'Já teve avaliação',
                falta_avaliar: 'Falta avaliar'
            }
            this.controle.carregando = false
        },
        carregando() {
            this.controle.carregando = true
        },
        exportar() {
            this.exportando = true
            axios
                .post(`${URL_ADMIN}/cadastro/avaliacoes/avaliacao/export`, this.controle.dados)
                .then((response) => {
                    mostraSucesso('', response.data.msg)
                    this.exportando = false
                })
                .catch((error) => {
                    mostraErro('', 'Erro ao exportar avaliações')
                    this.exportando = false
                })
        },
        atualizar() {
            if (this.$refs && this.$refs.componente) {
                this.$refs.componente.atual = 1
            }
            if (this.$refs && this.$refs.componente && this.$refs.componente.buscar) {
                this.$refs.componente.buscar()
            }
        }
    }
}
</script>

<style scoped>
.card-header {
    background-color: white;
}

.btn-link {
    font-weight: 400;
    color: white;
    text-decoration: none;
}

.btn-link:hover {
    color: #dddddd;
}

.my-custom-list {
    background-color: #f0f0f0;
    border: 1px solid #ddd;
    padding: 10px;
}

.sortable-item {
    background-color: #ffffff;
    display: flex;
    justify-content: space-between; /* Alinha o ícone e o conteúdo à direita */
    align-items: center; /* Centraliza verticalmente */
    padding: 10px;
    border: 1px solid #ccc;
    margin-bottom: 5px;
    border-radius: 4px;
    cursor: grab;
}

.delete-icon {
    margin-left: 10px; /* Espaço entre o ícone e o conteúdo */
}

.item-content {
    flex: 1; /* O conteúdo ocupa o espaço restante na linha */
}

/* Adicione estilos ao ícone de arrastar conforme necessário */
.delete-icon i {
    font-size: 14px;
    color: #434344;
    cursor: pointer;
}

.delete-icon i:hover {
    color: #f85454;
}

.dragging {
    background-color: red; /* Cor de fundo quando o item está sendo arrastado */
}

.avaliacao-periodo {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    white-space: nowrap;
    font-size: 0.8125rem;
    color: #212529;
}

.avaliacao-periodo__data {
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}

.avaliacao-periodo__sep {
    color: #adb5bd;
    font-weight: 400;
}

.avaliacao-progresso {
    min-width: 11.5rem;
    text-align: left;
    line-height: 1.25;
}

.avaliacao-progresso__topo,
.avaliacao-progresso__rodape {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    font-size: 0.75rem;
    color: #6c757d;
    white-space: nowrap;
}

.avaliacao-progresso__topo strong,
.avaliacao-progresso__rodape strong {
    color: #212529;
    font-weight: 600;
}

.avaliacao-progresso__barra {
    height: 0.4rem;
    margin: 0.28rem 0;
    background-color: #e9ecef;
    border-radius: 999px;
    overflow: hidden;
}

.avaliacao-progresso__barra .progress-bar {
    border-radius: 999px;
}

.avaliacao-progresso__rodape .badge {
    font-size: 0.6875rem;
    font-weight: 600;
    line-height: 1.2;
}
</style>
