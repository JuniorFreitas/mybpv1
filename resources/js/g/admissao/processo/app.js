import { createApp } from 'vue'
import { registerGlobals } from '../../../registerGlobals'
import endereco from '../../../components/Endereco'
import DadosBancarios from '../../../components/DadosBancarios'
import datepicker from '../../../components/DatePicker'
import DateRangeFilter from '../../../components/DateRangeFilter.vue'
import ComboboxAutoComplete from '../../../components/ComboboxAutoComplete.vue'
import FiltroListagem from '../../../components/ui/FiltroListagem.vue'
import upload from '../../../components/Upload'
import telefone from '../../../components/Telefones'
import DadosPessoais from '../../../components/entrevistas/DadosPessoaisTexto'
import FormResultadoIntegrado from '../../../components/entrevistas/FormResultadoIntegrado'
import formAdmissao from '../../../components/admissao/processo/formAdmissao'
import Select2 from '../../../components/Select2/Select2'
import configselect2 from '../../../components/Select2/mixSelec2'
import Utils from '../../../mixins/Utils'
import Validacoes from '../../../mixins/Validacoes'
import ComboboxValidation from '../../../mixins/ComboboxValidation'
import ExportacaoMixin from '../../../mixins/Exportacoes'
import dependentes from '../../../components/admissao/processo/Dependentes'
import FeriasAdquiridas from '../../../components/admissao/processo/FeriasAdquiridas'
import { lerVisualizacaoListagem } from '../../../utils/visualizacaoListagem'
import { posicionarMenuAcoes } from '../../../utils/posicionarMenuAcoes'
import { marcarFoto3x4ThumbSeCompleta } from '../../../utils/foto3x4Thumb'
const app = createApp({
    mixins: [configselect2, Utils, Validacoes, ExportacaoMixin, ComboboxValidation],
    components: {
        endereco,
        datepicker,
        DateRangeFilter,
        ComboboxAutoComplete,
        FiltroListagem,
        upload,
        telefone,
        DadosPessoais,
        formAdmissao,
        FormResultadoIntegrado,
        DadosBancarios,
        Select2,
        dependentes,
        FeriasAdquiridas
    },
    data() {
        return {
            tituloJanela: 'Admissão',
            visualizacao: lerVisualizacaoListagem('admissao-processo', 'lista'),
            preload: false,
            preloadExportacao: false,
            editando: false,
            apagado: false,
            cadastrado: false,
            cadastrando: false,
            atualizado: false,
            visualizar: false,
            // disabled: true,
            disabledInput: false,
            btnBuscar: false,
            encontrou: false,

            permissoes: [],
            filtrarDemitidos: false,

            AUTENTICADO,
            cliente_id: '',
            cliente_area_id: 0,

            formulario_open: '',

            colunasTabela: [
                {
                    label: 'PCD',
                    checked: false,
                    id: 'pcd'
                },
                {
                    label: 'ENC. DOCUMENTO',
                    checked: true,
                    id: 'enc_documento'
                },
                {
                    label: 'ENC. EXAME',
                    checked: true,
                    id: 'enc_exame'
                },
                {
                    label: 'ENC. TREINAMENTO',
                    checked: true,
                    id: 'enc_treinamento'
                },
                {
                    label: 'RESP. ECAMINHAMENTO',
                    checked: true,
                    id: 'resp_encaminhamento'
                },
                {
                    label: 'CRACHÁ',
                    checked: true,
                    id: 'cracha'
                },
                {
                    label: 'FOTO 3x4',
                    checked: true,
                    id: 'foto_3x4'
                }
            ],

            exibiFormulario: false,
            possuiCadastro: false,

            urlAnexoUpload: '',
            anexoUploadAndamento: false,

            hash: `mastertag_${parseInt(Math.random() * 999999)}`,
            filtrosAvancadosAbertos: false,
            urlExportacao: `${URL_ADMIN}/admissao/export`,

            todos_municipios: `autocomplete/todos-municipios`,

            URL_ADMIN,

            selecionados: [],
            selecionaTudo: false,

            dropdownAbertoKey: null,

            lista_sexos: [],
            lista_estados_civis: [],
            lista_ccs: null,

            formAvulsa: {
                preload: false,
                cadastrado: false,
                cadastrando: false,
                ex_funcionario: false,
                pos_admissao_verificar: false,

                curriculo: {
                    cpf: '',
                    rg: '',
                    rg_data_emissao: '',
                    naturalidade: '',
                    nome: '',
                    nascimento: '',
                    pcd: '',
                    cid: '',
                    email: '',
                    logradouro: '',
                    complemento: '',
                    bairro: '',
                    municipio: '',
                    uf: '',
                    cep: '',
                    municipio_id: '',
                    cnh: '',

                    sexo: '',
                    estado_civil: '',

                    filiacao_pai: '',
                    filiacao_mae: '',

                    formacao: 7,
                    formacao_curso: '',

                    autocomplete_label_municipio_modal: '',
                    autocomplete_label_municipio_modal_anterior: '',

                    foto_tres: [],
                    foto_tres_delete: [],

                    telefones: [
                        {
                            detalhe: '',
                            id: 0,
                            numero: '',
                            pais: '55',
                            principal: true,
                            ramal: '',
                            tipo: 'whatsapp'
                        }
                    ],
                    telefonesDelete: [],

                    dependentes: [],
                    dependentesDelete: []
                },

                feedback: {
                    selecionado: 'sim',
                    vaga_id: '',

                    interesse: true,
                    vaga_projeto_id: '',
                    autocomplete_label_vaga_modal: '',
                    autocomplete_label_vaga_modal_anterior: '',

                    autocomplete_label_cliente_modal: '',
                    autocomplete_label_cliente_modal_anterior: '',

                    banco_conta: {
                        banco: 'Banco do Brasil',
                        agencia: '',
                        conta: '',
                        pix: false,
                        tipochavepix: '',
                        chavepix: ''
                    }
                },

                parecer_rh: {
                    ex_funcionario: '',
                    calca: '',
                    bota: '',
                    camisa_protecao: '',
                    camisa_meia: '',
                    turnos_seis_por_dois: '',
                    indicacao: '',
                    indicado_por: ''
                },

                parecer_tecnica: {
                    indicado_area: '',
                    experiencia_cargas_rigger: 'NÃO SE APLICA',
                    opera_plat_movel: 'NÃO SE APLICA',
                    opera_plat_ponte: 'NÃO SE APLICA'
                },

                parecer_rota: {
                    bairro_rota: '',
                    ponto_referencia_rota: '',
                    ponto_referencia_residencia: ''
                },

                parecer_teste: {
                    qual_teste: '',
                    parecer_final_teste: 'NÃO SE APLICA'
                },

                resultado_integrado: {
                    documentos_entregue: '',
                    documentos_entregue_data: '',
                    encaminhado_exame: '',
                    encaminhado_exame_data: '',
                    centro_custo_id: '',
                    filial: false,
                    centro_custo_filial_id: '',
                    encaminhado_treinamento: '',
                    encaminhado_treinamento_data: '',
                    excessao: '',
                    autorizado_por: '',
                    responsavel_envio: ''
                },

                admissao: {
                    filial: false,
                    centro_custo_filial_id: '',
                    area_etiqueta_id: '',
                    centro_custo_id: '',
                    contrato: '',
                    funcao: '',
                    salario: '0,00',
                    status: '',
                    documento: '',
                    documento_portaria: '',
                    tipo_admissao: '',
                    tipo_treinamento: '',
                    treinamento: '',
                    data_treinamento: '',
                    carteira_treinamento: '',
                    nr_trinta_tres: '',
                    data_nr_trinta_tres: '',
                    nr_trinta_cinco: '',
                    data_nr_trinta_cinco: '',
                    trinta_dois_sessenta: '',
                    data_trinta_dois_sessenta: '',
                    numero_cracha: '',
                    matricula: '',
                    pis: '',
                    prazo_experiencia: '',
                    data_encerramento: '',
                    dados_admissoes: {
                        ctps_numero: '',
                        ctps_serie: '',
                        ctps_data_emissao: '',
                        titulo_eleitor_numero: '',
                        titulo_eleitor_sessao: '',
                        titulo_eleitor_zona: '',
                        ctps_uf: '',
                        cert_reservista_num: '',
                        cert_reservista_categoria: ''
                    },
                    // data_aso: "",
                    ultimo_aso: {
                        data_realizacao: ''
                    },
                    foto_escaneada: '',
                    status_carteira_treinamento: '',
                    data_admissao: '',
                    data_adm_prevista: '',

                    data_entrega_area: '',
                    biometria: '',
                    data_biometria: '',

                    indicado_por: '',
                    indicado_area: '',

                    filiacao_pai: '',
                    filiacao_mae: '',
                    nome: '',
                    calca: '',
                    bota: '',
                    camisa_protecao: '',
                    camisa_meia: '',

                    foto_tres: [],
                    foto_tresDel: [],
                    ferias_adquiridas: [],
                    ferias_adquiridasDelete: []
                }
            },

            formAvulsaDefault: null,

            form: {
                id: '',
                vaga_id: '',
                autocomplete_label_vaga_modal: '',
                autocomplete_label_vaga_modal_anterior: '',

                cliente_id: '',
                autocomplete_label_cliente_modal: '',
                autocomplete_label_cliente_modal_anterior: '',
                vaga_projeto_id: '',

                banco_conta: {
                    banco: 'Banco do Brasil',
                    agencia: '',
                    conta: '',
                    pix: false,
                    tipochavepix: '',
                    chavepix: ''
                },

                curriculo: {
                    nome: '',
                    email: '',
                    nascimento: '',
                    municipio_id: '',
                    rg: '',
                    pcd: '',
                    sexo: '',
                    estado_civil: '',
                    rg_data_emissao: '',
                    naturalidade: '',
                    autocomplete_label_municipio_modal: '',
                    autocomplete_label_municipio_modal_anterior: '',
                    foto_tres: [],
                    foto_tres_delete: [],
                    formacao: '',

                    telefones: [
                        {
                            detalhe: '',
                            id: 0,
                            numero: '',
                            pais: '55',
                            principal: true,
                            ramal: '',
                            tipo: 'whatsapp'
                        }
                    ],
                    telefonesDelete: [],

                    dependentes: [],
                    dependentesDelete: []
                },

                certificados_nr: [],
                certificados_nrDelete: [],
                cursos_formacoes: [],
                cursos_formacoesDelete: [],

                parecer_rh: {
                    feedback_id: '',
                    formulario_id: '',
                    destro: '',
                    ex_funcionario: '',
                    cnh: '',
                    cnh_tipo: '',
                    mora_com_quem: '',
                    rota_bairro: '',
                    calca: '',
                    bota: '',
                    camisa_protecao: '',
                    camisa_meia: '',
                    casado: '',
                    tempodeconvivencia: '',
                    filhos: '',
                    qnt_filhos: '',
                    conjuge_trabalha: '',
                    trabalho_conjuge: '',
                    religioso: '',
                    religiao_praticante: '',
                    fuma: '',
                    frequencia_fuma: '',
                    bebe: '',
                    frequencia_bebe: '',
                    nr_dez: '',
                    indicacao: '',
                    indicado_por: '',
                    alumar_experiencia: '',
                    alumar_experiencia_area: '',
                    outra_industria_experiencia: '',
                    outra_industria_nome: '',
                    grau_instrucao: '',
                    horaextra: '',
                    turnos_seis_por_dois: '',
                    noturno: '',
                    acidente_trabalho: '',
                    acidente_trabalho_qual: '',
                    afastamento_inss: '',
                    afastamento_inss_qual: '',
                    situacao_saude: '',
                    comportamento_seguro: '',
                    energia_para_trabalho: '',
                    postura: '',
                    historico_profissional: '',
                    historico_educacional: '',
                    objetivos_expectativas: '',
                    auto_imagem: '',
                    competencias: '',
                    comportamento_etico: '',
                    comprometimento: '',
                    comunicacao: '',
                    cultura_qualidade: '',
                    foco_cliente: '',
                    iniciativa: '',
                    orientacao_resultados: '',
                    trabalho_equipe: '',
                    parecer_final: '',
                    parecer_final_um: '',
                    nota: '',
                    comentarios: '',
                    entrevistador: '',
                    quem_entrevistou: '',

                    nota_digitacao: '',
                    dinamicadegrupo: '',
                    obs_dinamicadegrupo: '',
                    experiencia_callcenter: '',
                    disponibilidade_horarios: '',
                    turnos_seis_por_um: '',
                    horario_preferencial: '',
                    obs_call: '',
                    obs_horario: '',

                    individual_rh: {
                        parecer: '',
                        nota: '',
                        entrevistado_por: '',
                        comentario: '',
                        avaliacao_psicologica: ''
                    },

                    gestor_rh: {
                        parecer: '',
                        indicado_para: '',
                        nota: '',
                        entrevistado_por: '',
                        comentario: ''
                    },

                    entrevista_rh: {
                        parecer: '',
                        indicado_para: '',
                        nota: '',
                        entrevistado_por: '',
                        comentario: ''
                    }
                },

                admissao: {
                    filial: false,
                    centro_custo_filial_id: '',
                    feedback_id: '',
                    area_etiqueta_id: '',
                    centro_custo_id: '',
                    contrato: '',
                    funcao: '',
                    salario: '0,00',
                    status: '',
                    documento: '',
                    documento_portaria: '',
                    tipo_admissao: '',
                    tipo_treinamento: '',
                    treinamento: '',
                    data_treinamento: '',
                    carteira_treinamento: '',
                    nr_trinta_tres: '',
                    data_nr_trinta_tres: '',
                    nr_trinta_cinco: '',
                    data_nr_trinta_cinco: '',
                    trinta_dois_sessenta: '',
                    data_trinta_dois_sessenta: '',
                    numero_cracha: '',
                    matricula: '',
                    pis: '',
                    prazo_experiencia: '',
                    data_encerramento: '',
                    dados_admissoes: {
                        ctps_numero: '',
                        ctps_serie: '',
                        ctps_data_emissao: '',
                        titulo_eleitor_numero: '',
                        titulo_eleitor_sessao: '',
                        titulo_eleitor_zona: '',
                        ctps_uf: '',
                        cert_reservista_num: '',
                        cert_reservista_categoria: ''
                    },
                    // data_aso: "",
                    ultimo_aso: {
                        data_realizacao: ''
                    },
                    foto_escaneada: '',
                    status_carteira_treinamento: '',
                    data_admissao: '',
                    data_adm_prevista: '',

                    data_entrega_area: '',
                    biometria: '',
                    data_biometria: '',

                    indicado_por: '',
                    indicado_area: '',

                    filiacao_pai: '',
                    filiacao_mae: '',
                    nome: '',
                    calca: '',
                    bota: '',
                    camisa_protecao: '',
                    camisa_meia: '',

                    ferias_adquiridas: [],
                    ferias_adquiridasDelete: [],

                    foto_tres: [],
                    foto_tresDel: []
                },

                resultado_integrado: {
                    documentos_entregue: '',
                    documentos_entregue_data: '',
                    encaminhado_exame: '',
                    encaminhado_exame_data: '',
                    centro_custo_id: '',
                    filial: false,
                    centro_custo_filial_id: '',
                    encaminhado_treinamento: '',
                    encaminhado_treinamento_data: '',
                    excessao: '',
                    autorizado_por: '',
                    responsavel_envio: ''
                }
            },

            formDefault: null,

            form_massa: {
                selecionados: null,
                preload: false,
                selecionado: 'sim',
                tipo_admissao: '',
                prazo_experiencia: '',
                data_encerramento: '',
                documento_portaria: '',
                // data_aso: "",
                ultimo_aso: {
                    data_realizacao: ''
                },
                status_carteira_treinamento: '',
                padrao_treinamento_id: null,
                status: '',
                data_admissao: '',
                data_entrega_area: '',
                biometria: ''
            },
            form_massaDefault: null,
            padroes_treinamento: [],

            formResultadoIntegrado: {
                curriculo_id: null
            },
            formResultadoIntegradoDefault: null,

            lista: [],
            listaStatusAdmissao: [],
            listaTipoAdmissao: [],
            vagas: [],
            areasEtiquetas: [],
            listaProjetos: [],
            opcoesFormacaoModal:
                typeof window !== 'undefined' && Array.isArray(window.__MYBP_ESCOLARIDADES)
                    ? window.__MYBP_ESCOLARIDADES
                    : [],

            modeldemissao: {
                preload: false,
                form: {
                    admissao_id: '',
                    feedback_id: '',
                    curriculo_id: '',
                    nome: '',
                    cpf: '',
                    cargo: '',
                    funcao: '',
                    data_admissao: '',
                    status: '',

                    cipa: 0,
                    data_desmobilizacao: '',
                    motivo_rescisao_id: 1,
                    outro_motivo: 'Demissão avulsa via sistema',
                    tipo_aviso_id: 1,
                    solicitado_por: '',
                    comentario: 'Demissão avulsa via sistema',
                    user_id: ''
                }
            },

            modeldemissaoDefault: null,

            controle: {
                carregando: false,
                dados: {
                    caminho_autocomplete: `autocomplete/todas-vagas-ativas`,
                    autocomplete_label_anterior: '',
                    autocomplete_label: '',
                    caminho_cliente_autocomplete: `autocomplete/todos-clientes-ativos`,
                    autocomplete_label_cliente_anterior: '',
                    autocomplete_label_cliente: '',
                    pages: 20,
                    cliente_custom: '',
                    campoBusca: '',
                    campoVaga: '',
                    campoLido: '',
                    campoFiltro: '',
                    campoPcd: '',
                    campoCliente: '',
                    campoStatusAdmissao: '',
                    campoTipoAdmissao: '',
                    campoUf: '',
                    campoAso: '',
                    campoAdmissao: '',
                    campoDemitido: false,
                    campoCnpj: '',
                    campoCentroCusto: '',
                    filtroPeriodo: false,
                    dataInicio: '',
                    dataFim: '',
                    filtroAso: false,
                    dataInicioAso: '',
                    dataFimAso: '',
                    filtroDataAdmissao: false,
                    dataInicioAdmissao: '',
                    dataFimAdmissao: '',
                    campoCPF: ''
                }
            }
        }
    },
    computed: {
        comAdm() {
            return this.lista.filter((item) => {
                return item.admissao
            })
        },
        tudoMarcado() {
            let totalItens = this.comAdm.length
            let totalEncontrado = 0

            if (totalItens === 0) {
                return false
            }

            this.comAdm.forEach((item) => {
                let id = item.id
                if (this.selecionados.indexOf(id) >= 0) {
                    totalEncontrado++
                    //faz nada
                } else {
                    return false
                }
            })
            let resultado = totalItens === totalEncontrado
            this.selecionaTudo = resultado
            return resultado
        },
        paramsExport() {
            let params = {
                selecionados: this.selecionados
            }
            return _.merge(params, this.controle.dados)
        },

        // Autenticado() {
        //     console.log(this.$root.$data.AUTENTICADO)
        //     return this.$root.$data.AUTENTICADO;
        // },

        totalFiltrosAtivos() {
            const d = this.controle.dados
            let total = [d.campoBusca, d.campoCPF, d.campoStatusAdmissao, d.campoTipoAdmissao, d.campoVaga, d.campoUf, d.campoCentroCusto]
                .filter((v) => v !== '' && v !== null && v !== undefined).length
            if (this.AUTENTICADO?.temFilial && d.campoCnpj) total++
            if (d.filtroPeriodo && d.dataInicio && d.dataFim) total++
            if (d.filtroAso && d.dataInicioAso && d.dataFimAso) total++
            if (d.filtroDataAdmissao && d.dataInicioAdmissao && d.dataFimAdmissao) total++
            if (d.campoDemitido === true) total++
            if (Number(d.pages) !== 20) total++
            return total
        },
        campoBuscaUnificada() {
            const d = this.controle.dados
            if (d.campoCPF) return d.campoCPF
            return d.campoBusca || ''
        },
        buscaUnificadaEhCpf() {
            return !!this.controle.dados.campoCPF
        },
        totalFiltrosAtivosAvancados() {
            const d = this.controle.dados
            let total = [d.campoVaga, d.campoUf].filter((v) => v !== '' && v !== null && v !== undefined).length
            if (d.filtroPeriodo && d.dataInicio && d.dataFim) total++
            if (d.filtroAso && d.dataInicioAso && d.dataFimAso) total++
            if (d.filtroDataAdmissao && d.dataInicioAdmissao && d.dataFimAdmissao) total++
            if (d.campoDemitido === true) total++
            if (Number(d.pages) !== 20) total++
            return total
        },
        opcoesSexoModal() {
            return (this.lista_sexos || []).map((item) => ({ value: item, label: String(item) }))
        },
        opcoesEstadoCivilModal() {
            return (this.lista_estados_civis || []).map((item) => ({ value: item, label: String(item) }))
        },
        opcoesSimNaoModal() {
            return [
                { value: 'sim', label: 'Sim' },
                { value: 'nao', label: 'Não' }
            ]
        },
        opcoesCalcaModal() {
            return Array.from({ length: 23 }, (_, i) => {
                const n = String(34 + i)
                return { value: n, label: n }
            })
        },
        opcoesBotaModal() {
            return Array.from({ length: 18 }, (_, i) => {
                const n = String(33 + i)
                return { value: n, label: n }
            })
        },
        opcoesCamisaProtModal() {
            return Array.from({ length: 5 }, (_, i) => {
                const n = String(2 + i)
                return { value: n, label: n }
            })
        },
        opcoesCamisaMeiaModal() {
            return ['P', 'M', 'G', 'GG', 'XG'].map((v) => ({ value: v, label: v }))
        },
        opcoesTecnicaModal() {
            return [
                { value: '', label: 'NÃO INFORMADO' },
                { value: 'NÃO SE APLICA', label: 'NÃO SE APLICA' },
                { value: 'Sim', label: 'Sim' },
                { value: 'Não', label: 'Não' }
            ]
        },
        opcoesTecnicaPonteModal() {
            return [
                { value: '', label: 'NÃO INFORMADO' },
                { value: 'NÃO SE APLICA', label: 'NÃO SE APLICA' },
                { value: 'true', label: 'Sim' },
                { value: 'false', label: 'Não' }
            ]
        },
        opcoesProjetoModal() {
            return (this.listaProjetos || []).map((item) => ({
                value: item.id,
                label: ((item.projeto && item.projeto.nome) || 'Projeto') + ' - (' + item.qnt_preenchida + ' de ' + item.qnt_total + ')',
                meta: item.tem_vaga ? '' : 'Sem vaga'
            }))
        },
        opcoesMassaTipoAdmissao() {
            return ['TEMPORARIO', 'INTERMITENTE', 'DETERMINADO', 'FIXO', 'PJ'].map((v) => ({ value: v, label: v }))
        },
        opcoesMassaPrazo() {
            return ['Nenhum', '30+30', '45+45', '30+60', '60+30'].map((v) => ({ value: v, label: v }))
        },
        opcoesMassaStatusSimples() {
            return ['PENDENTE', 'CONCLUIDO'].map((v) => ({ value: v, label: v }))
        },
        opcoesMassaCarteira() {
            return ['PENDENTE', 'AGUARDANDO TREINAMENTO', 'ENTREGUE'].map((v) => ({ value: v, label: v }))
        },
        opcoesMassaPadrao() {
            return (this.padroes_treinamento || []).map((s) => ({ value: s.id, label: s.nome }))
        },
        opcoesMassaStatus() {
            return (this.listaStatusAdmissao || []).map((item) => {
                const value = typeof item === 'object' ? item.id ?? item.value ?? item.label : item
                const label = typeof item === 'object' ? item.label || item.nome || String(value) : String(item)
                return { value, label }
            })
        },
        formMassaBiometriaCombo: {
            get() { return this.boolToCombo(this.form_massa && this.form_massa.biometria) },
            set(v) { if (this.form_massa) this.form_massa.biometria = this.comboToBool(v) }
        },
        formCurriculoPcdCombo: {
            get() { return this.boolToCombo(this.form && this.form.curriculo && this.form.curriculo.pcd) },
            set(v) { if (this.form && this.form.curriculo) this.form.curriculo.pcd = this.comboToBool(v) }
        },
        formParecerExFuncionarioCombo: {
            get() { return this.boolToCombo(this.form && this.form.parecer_rh && this.form.parecer_rh.ex_funcionario) },
            set(v) { if (this.form && this.form.parecer_rh) this.form.parecer_rh.ex_funcionario = this.comboToBool(v) }
        },
        formParecerTurnoCombo: {
            get() { return this.boolToCombo(this.form && this.form.parecer_rh && this.form.parecer_rh.turnos_seis_por_dois) },
            set(v) { if (this.form && this.form.parecer_rh) this.form.parecer_rh.turnos_seis_por_dois = this.comboToBool(v) }
        },
        formParecerIndicacaoCombo: {
            get() { return this.boolToCombo(this.form && this.form.parecer_rh && this.form.parecer_rh.indicacao) },
            set(v) { if (this.form && this.form.parecer_rh) this.form.parecer_rh.indicacao = this.comboToBool(v) }
        },
        formAvulsaPcdCombo: {
            get() {
                return this.boolToCombo(
                    this.formAvulsa && this.formAvulsa.curriculo && this.formAvulsa.curriculo.pcd
                )
            },
            set(v) {
                if (this.formAvulsa && this.formAvulsa.curriculo) {
                    this.formAvulsa.curriculo.pcd = this.comboToBool(v)
                }
            }
        },
        formAvulsaExFuncCombo: {
            get() {
                return this.boolToCombo(
                    this.formAvulsa && this.formAvulsa.parecer_rh && this.formAvulsa.parecer_rh.ex_funcionario
                )
            },
            set(v) {
                if (this.formAvulsa && this.formAvulsa.parecer_rh) {
                    this.formAvulsa.parecer_rh.ex_funcionario = this.comboToBool(v)
                }
            }
        },
        formAvulsaTurnoCombo: {
            get() {
                return this.boolToCombo(
                    this.formAvulsa && this.formAvulsa.parecer_rh && this.formAvulsa.parecer_rh.turnos_seis_por_dois
                )
            },
            set(v) {
                if (this.formAvulsa && this.formAvulsa.parecer_rh) {
                    this.formAvulsa.parecer_rh.turnos_seis_por_dois = this.comboToBool(v)
                }
            }
        },
        formAvulsaIndicacaoCombo: {
            get() {
                return this.boolToCombo(
                    this.formAvulsa && this.formAvulsa.parecer_rh && this.formAvulsa.parecer_rh.indicacao
                )
            },
            set(v) {
                if (this.formAvulsa && this.formAvulsa.parecer_rh) {
                    this.formAvulsa.parecer_rh.indicacao = this.comboToBool(v)
                }
            }
        },
        filtroStatusAdmissaoOpcoes() {
            const opcoes = [{ value: '', label: 'Todos os status' }]
            ;(this.listaStatusAdmissao || []).forEach((item) => {
                const value = typeof item === 'object' ? item.id ?? item.value ?? item.label : item
                const label = typeof item === 'object' ? item.label || item.nome || String(value) : String(item)
                if (value !== '' && value != null) opcoes.push({ value, label })
            })
            return opcoes
        },
        filtroTipoAdmissaoOpcoes() {
            const opcoes = [{ value: '', label: 'Todos os tipos' }]
            ;(this.listaTipoAdmissao || []).forEach((item) => {
                const value = typeof item === 'object' ? item.id ?? item.value ?? item.label : item
                const label = typeof item === 'object' ? item.label || item.nome || String(value) : String(item)
                if (value !== '' && value != null) opcoes.push({ value, label })
            })
            return opcoes
        },
        filtroUfOpcoes() {
            const opcoes = [{ value: '', label: 'Todos os estados' }]
            ;(this.ufs || []).forEach((uf) => opcoes.push({ value: uf, label: uf }))
            return opcoes
        },
        filtroCnpjOpcoes() {
            const opcoes = [{ value: '', label: 'Todas as lotações' }]
            if (!this.lista_ccs || !this.lista_ccs.cnpjs) return opcoes
            Object.keys(this.lista_ccs.cnpjs).forEach((key) => {
                const item = this.lista_ccs.cnpjs[key]
                opcoes.push({
                    value: key,
                    label: `${item.nome_fantasia} - ${item.cnpj}`,
                    meta: item.cnpj
                })
            })
            return opcoes
        },
        filtroCentroCustoOpcoes() {
            const opcoes = [{ value: '', label: 'Todos os centros de custo' }]
            ;(this.filtroListaCentroCustoCnpj || []).forEach((item) => {
                if (!item) return
                const value = item.matriz ? item.id : item.filial_id
                if (value === '' || value == null) return
                opcoes.push({ value, label: item.label || String(value), raw: item })
            })
            opcoes.push({ value: '--naoinformado--', label: '--- Não Informado ---' })
            return opcoes
        },
        filtroDemitidoOpcoes() {
            return [
                { value: 'false', label: 'Não' },
                { value: 'true', label: 'Sim' }
            ]
        },
        filtroPagesOpcoes() {
            return (this.por_pagina || [20, 50, 100, 150]).map((n) => ({ value: n, label: String(n) }))
        },
        campoDemitidoCombo: {
            get() {
                return this.controle.dados.campoDemitido ? 'true' : 'false'
            },
            set(v) {
                this.controle.dados.campoDemitido = v === true || v === 'true'
            }
        },
        campoPagesCombo: {
            get() {
                return this.controle.dados.pages
            },
            set(v) {
                const n = Number(v)
                this.controle.dados.pages = Number.isFinite(n) && n > 0 ? n : 20
            }
        },
        filtroListaCentroCustoCnpj() {
            if (this.controle.dados.campoCnpj !== '' && this.AUTENTICADO.temFilial) {
                return this.lista_ccs.centros_custos[this.controle.dados.campoCnpj]
            }
            if (!this.AUTENTICADO.temFilial && this.lista_ccs) {
                return this.lista_ccs.centros_custos[Object.keys(this.lista_ccs.centros_custos)[0]]
            }
            return []
        }
    },
    watch: {
        'controle.dados': {
            handler() {
                if (this._syncUrlTimer) clearTimeout(this._syncUrlTimer)
                this._syncUrlTimer = setTimeout(() => this.syncUrlFiltros(), 400)
            },
            deep: true
        }
    },
    async mounted() {
        await this.getColunaTabelas()

        this.formDefault = _.cloneDeep(this.form) //copia
        this.formAvulsaDefault = _.cloneDeep(this.formAvulsa) //copia
        this.form_massaDefault = _.cloneDeep(this.form_massa) //copia
        this.formResultadoIntegradoDefault = _.cloneDeep(this.formResultadoIntegrado) //copia
        this.modeldemissaoDefault = _.cloneDeep(this.modeldemissao) //copia
        this.cliente_id = $('#cliente_id').val()
        if (this.cliente_id) {
            //diferente de BPSE
            this.controle.dados.campoCliente = parseInt(this.cliente_id)
            this.controle.dados.cliente_custom = parseInt(this.cliente_id)
        }
        this.urlParamGet()
            this.abrirFiltrosAvancadosSeNecessario()
        this.$nextTick(() => {
            const page = this.controle.dados.page
            if (this.$refs.componente && page >= 1) {
                this.$refs.componente.atual = page
            }
        })
        this.atualizar()
        this.listaVagas()
        document.addEventListener('click', this.onClickOutside)
    },
    beforeUnmount() {
        document.removeEventListener('click', this.onClickOutside)
    },
    methods: {
        posicionarMenuAcoes,
        colunaVisivel(id) {
            const coluna = (this.colunasTabela || []).find((item) => item.id === id)
            return !!(coluna && coluna.checked)
        },
        toggleDropdown(itemId) {
            if (!itemId) {
                return
            }
            const key = `processo:${itemId}`
            this.dropdownAbertoKey = this.dropdownAbertoKey === key ? null : key
        },
        isDropdownOpen(itemId) {
            return this.dropdownAbertoKey === `processo:${itemId}`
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
        boolToCombo(val) {
            if (val === true || val === 'true' || val === 1 || val === '1') return 'sim'
            if (val === false || val === 'false' || val === 0 || val === '0') return 'nao'
            return ''
        },
        comboToBool(v) {
            if (v === 'sim') return true
            if (v === 'nao') return false
            return ''
        },
        bancoContaPadrao() {
            return {
                banco: 'Banco do Brasil',
                agencia: '',
                conta: '',
                pix: false,
                tipochavepix: '',
                chavepix: ''
            }
        },
        /**
         * Garante feedback.banco_conta após Object.assign da busca CPF
         * (API pode omitir a chave e o select Tem PIX fica sem model).
         */
        garantirBancoContaAvulsa() {
            if (!this.formAvulsa.feedback) {
                this.formAvulsa.feedback = {}
            }
            const padrao = this.bancoContaPadrao()
            const atual = this.formAvulsa.feedback.banco_conta
            if (!atual || typeof atual !== 'object') {
                this.formAvulsa.feedback.banco_conta = { ...padrao }
                return
            }
            if (atual.pix === undefined || atual.pix === null) {
                atual.pix = false
            }
            if (atual.banco === undefined || atual.banco === null) {
                atual.banco = padrao.banco
            }
            if (atual.agencia === undefined || atual.agencia === null) {
                atual.agencia = ''
            }
            if (atual.conta === undefined || atual.conta === null) {
                atual.conta = ''
            }
            if (atual.tipochavepix === undefined || atual.tipochavepix === null) {
                atual.tipochavepix = ''
            }
            if (atual.chavepix === undefined || atual.chavepix === null) {
                atual.chavepix = ''
            }
        },
        fecharOutrosComboboxesModal() {},
        onFoto3x4ThumbLoad(item) {
            if (item) {
                item._foto3x4Ready = true
            }
        },
        onFoto3x4ThumbEl(el, item) {
            marcarFoto3x4ThumbSeCompleta(el, item)
        },
        onFoto3x4ThumbError(item) {
            if (item && item.curriculo) {
                item.curriculo.foto_3x4_thumb = null
                item._foto3x4Ready = false
            }
        },
        getDataAso(item) {
            if (item.admissao && item.admissao.ultimo_aso && item.admissao.ultimo_aso.data_realizacao) return item.admissao.ultimo_aso.data_realizacao
            if (item.ultimo_aso && item.ultimo_aso.data_realizacao) return item.ultimo_aso.data_realizacao
            return null
        },
        getDataDemissao(item) {
            if (item.admissao && item.admissao.demissao && item.admissao.demissao.data_desmobilizacao) return item.admissao.demissao.data_desmobilizacao
            return null
        },
        getTipoAdmissao(item) {
            return item.admissao && item.admissao.tipo_admissao ? item.admissao.tipo_admissao : null
        },
        async getColunaTabelas() {
            try {
                const response = await axios.get(`${URL_ADMIN}/admissao/colunas-tabela-processo`)
                this.colunasTabela = response.data
            } catch (err) {
                this.colunasTabela = []
            }
        },
        async atualizaColunaTabelas() {
            try {
                await axios.put(`${URL_ADMIN}/admissao/colunas-tabela-processo`, {
                    colunasTabela: this.colunasTabela
                })
            } catch (err) {}
        },
        formDemitir(item) {
            this.modeldemissao = _.cloneDeep(this.modeldemissaoDefault)
            this.modeldemissao.preload = true

            this.modeldemissao.form.admissao_id = item.admissao.id
            this.modeldemissao.form.curriculo_id = item.curriculo.id
            this.modeldemissao.form.feedback_id = item.admissao.feedback_id
            this.modeldemissao.form.status = item.admissao.status
            this.modeldemissao.form.nome = item.curriculo.nome
            this.modeldemissao.form.cpf = item.curriculo.cpf
            this.modeldemissao.form.cargo = item.admissao.cargo
            this.modeldemissao.form.funcao = item.admissao.funcao
            this.modeldemissao.form.data_admissao = item.admissao.data_admissao

            this.modeldemissao.form.user_id = this.AUTENTICADO.user_id
            this.modeldemissao.form.solicitado_por = this.AUTENTICADO.nome

            this.modeldemissao.preload = false
        },

        async demiteColaborador() {
            if (!this.exigirCampoData(this.modeldemissao.form.data_desmobilizacao, 'demitir-data', {
                toastMsg: 'Informe a data da demissão'
            })) {
                return
            }
            this.modeldemissao.preload = true
            await axios
                .post(`${URL_ADMIN}/admissao/demitir-via-privilegio`, this.modeldemissao.form)
                .then((response) => {
                    this.$refs.janelaDemitir?.fecharModal()
                    toastr.success(`Colaborador(a) ${this.modeldemissao.form.nome} foi demitido(a)!`, 'Sucesso!')
                    this.modeldemissao = _.cloneDeep(this.modeldemissaoDefault)
                    this.atualizar()
                })
                .catch((error) => {
                    this.modeldemissao.preload = false
                })
        },
        exibiColunaTabela(label) {
            let coluna = this.colunasTabela.find((item) => item.label === label)
            return coluna.checked
        },
        exibiColunaSingleCheckedTabela(label) {
            let coluna = this.colunasTabela.find((item) => item.label === label)
            return coluna.checked
        },
        changeCnpj() {
            this.controle.dados.campoCentroCusto = ''
            this.atualizar()
        },
        onSelectFiltro() {
            this.atualizar()
        },
        formatarCpfDigitos(valor) {
            const d = String(valor || '').replace(/\D/g, '').slice(0, 11)
            if (d.length <= 3) return d
            if (d.length <= 6) return `${d.slice(0, 3)}.${d.slice(3)}`
            if (d.length <= 9) return `${d.slice(0, 3)}.${d.slice(3, 6)}.${d.slice(6)}`
            return `${d.slice(0, 3)}.${d.slice(3, 6)}.${d.slice(6, 9)}-${d.slice(9)}`
        },
        parecePadraoCpf(valor) {
            const raw = String(valor || '').trim()
            if (!raw) return false
            if (!/^[\d.\-\s]+$/.test(raw)) return false
            const digitos = raw.replace(/\D/g, '')
            return digitos.length > 0 && digitos.length <= 11
        },
        onInputBuscaUnificada(event) {
            const valor = event && event.target ? event.target.value : ''
            const d = this.controle.dados
            if (!valor) {
                d.campoBusca = ''
                d.campoCPF = ''
                return
            }
            if (this.parecePadraoCpf(valor)) {
                const mascarado = this.formatarCpfDigitos(valor)
                d.campoCPF = mascarado
                d.campoBusca = ''
                if (event.target && event.target.value !== mascarado) {
                    event.target.value = mascarado
                }
                return
            }
            d.campoBusca = valor
            d.campoCPF = ''
        },
        onSelectCnpj() {
            this.changeCnpj()
        },
        onSelectDemitido() {
            this.atualizar()
        },
        onPeriodoChange() {
            this.atualizar()
        },
        fecharOutrosComboboxes(excetoId) {
            const mapa = {
                'admissao-processo-status': 'comboFiltroStatusAdmissao',
                'admissao-processo-tipo': 'comboFiltroTipoAdmissao',
                'admissao-processo-cnpj': 'comboFiltroCnpj',
                'admissao-processo-cc': 'comboFiltroCentroCusto',
                'admissao-processo-uf': 'comboFiltroUf',
                'admissao-processo-demitido': 'comboFiltroDemitido',
                'admissao-processo-pages': 'comboFiltroPages'
            }
            Object.keys(mapa).forEach((id) => {
                if (id === excetoId) return
                const ref = this.$refs[mapa[id]]
                if (ref && typeof ref.fechar === 'function') ref.fechar()
                else if (ref && typeof ref.close === 'function') ref.close()
            })
        },
        limparFiltros() {
            const pages = this.controle.dados.pages || 20
            const cnpjPadrao = !this.AUTENTICADO?.temFilial && this.lista_ccs?.cnpjs
                ? Object.keys(this.lista_ccs.cnpjs)[0]
                : ''
            this.controle.dados = {
                ...this.controle.dados,
                autocomplete_label_anterior: '',
                autocomplete_label: '',
                autocomplete_label_cliente_anterior: '',
                autocomplete_label_cliente: '',
                cliente_custom: '',
                campoBusca: '',
                campoVaga: '',
                campoLido: '',
                campoFiltro: '',
                campoPcd: '',
                campoCliente: '',
                campoStatusAdmissao: '',
                campoTipoAdmissao: '',
                campoUf: '',
                campoAso: '',
                campoAdmissao: '',
                campoDemitido: false,
                campoCnpj: cnpjPadrao,
                campoCentroCusto: '',
                filtroPeriodo: false,
                dataInicio: '',
                dataFim: '',
                filtroAso: false,
                dataInicioAso: '',
                dataFimAso: '',
                filtroDataAdmissao: false,
                dataInicioAdmissao: '',
                dataFimAdmissao: '',
                campoCPF: '',
                pages
            }
            this.atualizar()
        },
        buscaProjeto(vaga_aberta_id) {
            this.listaProjetos = []
            axios
                .get(`${URL_ADMIN}/busca-projetos/${vaga_aberta_id}`)
                .then((response) => {
                    this.listaProjetos = response.data.dados
                })
                .catch((error) => (this.formAvulsa.preload = false))
        },

        buscaTodosProjeto() {
            axios
                .get(`${URL_ADMIN}/busca-projetos/`)
                .then((response) => {
                    this.listaProjetos = response.data.dados
                })
                .catch((error) => (this.form.preload = false))
        },

        selecionaTodos() {
            this.selecionaTudo = !this.selecionaTudo
            if (this.selecionaTudo) {
                this.comAdm.map((item) => {
                    let id = item.id
                    if (this.selecionados.indexOf(id) === -1) {
                        this.selecionados.push(id)
                    }
                })
            } else {
                this.comAdm.map((item) => {
                    let id = item.id
                    let index = this.selecionados.indexOf(id)
                    if (index >= 0) {
                        this.selecionados.splice(index, 1)
                    }
                })
            }
        },
        // AVULSA
        buscaCpf() {
            if (valida_cpf_vazio(this.$refs.cpf)) {
                if (this.formAvulsa.curriculo.cpf.length === 14) {
                    this.disabledInput = true
                    this.exibiFormulario = false
                    this.formAvulsa.preload = true

                    axios
                        .post(`${URL_ADMIN}/admissao/busca-cpf`, {
                            cpf: this.formAvulsa.curriculo.cpf
                        })
                        .then((response) => {
                            let data = response.data
                            if (data.achou) {
                                Object.assign(this.formAvulsa, response.data)
                                Object.assign(this.form.admissao, response.data.admissao)
                                // Object.assign substitui feedback e pode remover banco_conta
                                this.garantirBancoContaAvulsa()
                                this.exibiFormulario = true
                                this.formAvulsa.preload = false
                                this.formAvulsa.ex_funcionario = data.ex_funcionario
                                this.formAvulsa.pos_admissao_verificar = data.pos_admissao_verificar
                            }

                            if (!data.achou) {
                                let cpf = this.formAvulsa.curriculo.cpf
                                this.formAvulsa = _.cloneDeep(this.formAvulsaDefault)
                                this.formAvulsa.curriculo.cpf = cpf
                                this.garantirBancoContaAvulsa()
                                this.exibiFormulario = true
                                this.formAvulsa.preload = false
                            }
                        })
                        .catch((error) => {
                            this.formAvulsa.preload = false
                            this.disabledInput = false
                            this.exibiFormulario = false
                        })
                }
            } else {
                this.disabledInput = false
                this.exibiFormulario = false
                this.formAvulsa.preload = false
            }
        },

        selecionaMunicipioModal(obj) {
            this.formAvulsa.curriculo.municipio_id = obj.id
            this.formAvulsa.curriculo.autocomplete_label_municipio_modal = obj.label
            this.formAvulsa.curriculo.autocomplete_label_municipio_modal_anterior = obj.label
        },

        resetaCampoMunicipioModal() {
            if (this.formAvulsa.curriculo.autocomplete_label_municipio_modal_anterior !== this.formAvulsa.curriculo.autocomplete_label_municipio_modal) {
                this.formAvulsa.curriculo.autocomplete_label_municipio_modal_anterior = ''
                this.formAvulsa.curriculo.autocomplete_label_municipio_modal = ''
                this.formAvulsa.curriculo.municipio_id = ''

                setTimeout(() => {
                    if (this.formAvulsa.curriculo.municipio_id === '') {
                        valida_campo_vazio($('#mun_' + this.hash), 1)
                        $('#janelaAdmissaoAvulsa #mun_' + this.hash)
                            .focus()
                            .trigger('blur')
                        mostraErro('Erro', 'O Campo Município não pode ficar vazio')
                    }
                }, 100)
            }
        },

        selecionaVagaModal(obj) {
            this.formAvulsa.feedback.vaga_id = obj.id
            this.formAvulsa.feedback.autocomplete_label_vaga_modal = obj.label
            this.formAvulsa.feedback.autocomplete_label_vaga_modal_anterior = obj.label
            this.buscaProjeto(obj.id)
        },
        resetaCampoVagaModal() {
            if (this.formAvulsa.feedback.autocomplete_label_vaga_modal_anterior !== this.formAvulsa.feedback.autocomplete_label_vaga_modal) {
                this.formAvulsa.feedback.autocomplete_label_vaga_modal_anterior = ''
                this.formAvulsa.feedback.autocomplete_label_vaga_modal = ''
                this.formAvulsa.feedback.vaga_id = ''
                this.form.feedback.vaga_projeto_id = ''
                this.listaProjetos = []
                setTimeout(() => {
                    if (this.formAvulsa.feedback.vaga_id === '') {
                        mostraErro('Erro', 'O Campo Vaga não pode ficar vazio')
                    }
                }, 100)
            }
        },

        selecionaVagaModalEditar(obj) {
            this.form.vagas_abertas_id = obj.id
            this.form.autocomplete_label_vaga_modal = obj.label
            this.form.autocomplete_label_vaga_modal_anterior = obj.label
            this.buscaProjeto(obj.id)
        },
        resetaCampoVagaModalEditar() {
            if (this.form.autocomplete_label_vaga_modal_anterior !== this.form.autocomplete_label_vaga_modal) {
                this.form.autocomplete_label_vaga_modal_anterior = ''
                this.form.autocomplete_label_vaga_modal = ''
                this.form.vagas_abertas_id = ''
                this.form.feedback.vaga_projeto_id = ''
                this.listaProjetos = []
                setTimeout(() => {
                    if (this.form.vagas_abertas_id === '') {
                        mostraErro('Erro', 'O Campo Vaga não pode ficar vazio')
                    }
                }, 100)
            }
        },
        selecionaClienteModal(obj) {
            setTimeout(() => {
                this.formAvulsa.feedback.cliente_id = 0
                this.formAvulsa.feedback.cliente_id = obj.id
                this.formAvulsa.feedback.autocomplete_label_cliente_modal = obj.label
                this.formAvulsa.feedback.autocomplete_label_cliente_modal_anterior = obj.label
            }, 50)
        },
        resetaCampoClienteModal() {
            if (this.formAvulsa.feedback.autocomplete_label_cliente_modal_anterior !== this.formAvulsa.feedback.autocomplete_label_cliente_modal) {
                this.formAvulsa.feedback.autocomplete_label_cliente_modal_anterior = ''
                this.formAvulsa.feedback.autocomplete_label_cliente_modal = ''
                this.formAvulsa.feedback.cliente_id = ''
                setTimeout(() => {
                    if (this.formAvulsa.feedback.cliente_id === '') {
                        mostraErro('', 'O Campo Cliente não pode ficar vazio')
                    }
                }, 100)
            }
        },

        formCadastraAvulsa() {
            this.exibiFormulario = false
            this.disabledInput = false
            this.formAvulsa = _.cloneDeep(this.formAvulsaDefault) //copia
            this.form = _.cloneDeep(this.formDefault) //copia
            this.formulario_open = 'Avulsa'

            this.form.foto_tres = []
            this.form.foto_tresDel = []

            formReset()
            setupCampo()
        },

        /**
         * Dispara blur só em .validacampo visíveis, habilitados e sem readonly.
         */
        validaBlurNoModal(selector) {
            const $root = $(selector)
            $root.find('.validacampo:visible:enabled:not([readonly])').each(function () {
                this.focus()
                this.blur()
            })
        },

        /**
         * Erros só em campos visíveis + enabled + sem readonly.
         * Limpa marcas em disabled/readonly/ocultos.
         */
        temErroValidacaoModal(selector) {
            const $root = $(selector)
            $root.find(':input.is-invalid').each(function () {
                const ignorar =
                    this.disabled ||
                    this.readOnly ||
                    this.getAttribute('disabled') !== null ||
                    this.getAttribute('readonly') !== null ||
                    !$(this).is(':visible')
                if (!ignorar) return
                $(this).removeClass('is-invalid')
                $(this).siblings('div.invalid-feedback').remove()
                const wrap = this.closest && (this.closest('.mybp-combobox-wrap') || this.closest('.combobox-ac-wrap'))
                if (wrap) {
                    wrap.querySelectorAll('.invalid-feedback').forEach((n) => n.remove())
                }
            })
            return $root.find(':input:visible:enabled:not([readonly]).is-invalid').length > 0
        },

        CadastraAvulsa() {
            if (!this.exibiFormulario) {
                toastr.error('Conclua a busca pelo CPF e preencha os dados exibidos antes de salvar.', 'Atenção!')
                return false
            }

            formReset()

            if (!this.exigirCombobox(this.formAvulsaPcdCombo, 'avulsa-pcd', { toastMsg: 'Selecione a Cota PCD' })) {
                return false
            }
            if (
                !this.exigirCombobox(this.formAvulsaIndicacaoCombo, 'avulsa-indicacao', {
                    toastMsg: 'Informe se foi indicado'
                })
            ) {
                return false
            }

            this.validaBlurNoModal('#janelaAdmissaoAvulsa')
            $('#janelaAdmissaoAvulsa :input:visible:enabled').trigger('blur')

            if (this.temErroValidacaoModal('#janelaAdmissaoAvulsa')) {
                toastr.error('Verifique os campos', 'Atenção!')
                return false
            }

            if (['ADMITIDO', 'PRONTO PARA ADMISSÃO'].includes(this.form.admissao.status)) {
                if (this.form.admissao.data_admissao === '') {
                    valida_campo_vazio($('#data_admissao_' + this.hash), 1)
                    $('#janelaAdmissaoAvulsa #data_admissao_' + this.hash)
                        .focus()
                        .trigger('blur')
                    return
                }
            }

            if (this.formAvulsa.curriculo.telefones.length === 0) {
                this.formAvulsa.curriculo.telefones.push({
                    detalhe: '',
                    id: 0,
                    numero: '',
                    pais: '55',
                    principal: true,
                    ramal: '',
                    tipo: 'whatsapp'
                })
                mostraErro('', 'Insira pelo menos UM telefone de contato')
                return false
            }

            const telefonesAvulsa = this.$refs.telefonesAvulsa
            if (telefonesAvulsa && typeof telefonesAvulsa.validarCampos === 'function' && !telefonesAvulsa.validarCampos()) {
                return false
            }

            const enderecoAvulsa = this.$refs.enderecoAvulsa
            if (enderecoAvulsa && typeof enderecoAvulsa.validarCampos === 'function' && !enderecoAvulsa.validarCampos()) {
                return false
            }

            if (this.formAvulsa.feedback.vaga_id === '') {
                valida_campo_vazio($('#vaga_' + this.hash), 1)
                $('#janelaAdmissaoAvulsa #vaga_' + this.hash)
                    .focus()
                    .trigger('blur')
                mostraErro('', 'O campo vaga não pode ficar vazio')
                return false
            }

            const formRiAvulsa = this.$refs.formResultadoIntegradoAvulsa
            if (formRiAvulsa && typeof formRiAvulsa.validarCampos === 'function' && !formRiAvulsa.validarCampos()) {
                return false
            }

            const formAdmAvulsa = this.$refs.formAdmissaoAvulsa
            if (formAdmAvulsa && typeof formAdmAvulsa.validarCampos === 'function' && !formAdmAvulsa.validarCampos()) {
                return false
            }

            const dependentesAvulsa = this.$refs.dependentesAvulsa
            if (
                dependentesAvulsa &&
                typeof dependentesAvulsa.validarCampos === 'function' &&
                !dependentesAvulsa.validarCampos()
            ) {
                return false
            }

            const dadosBancariosAvulsa = this.$refs.dadosBancariosAvulsa
            if (
                dadosBancariosAvulsa &&
                typeof dadosBancariosAvulsa.validarCampos === 'function' &&
                !dadosBancariosAvulsa.validarCampos()
            ) {
                return false
            }

            this.formAvulsa.admissao = this.form.admissao
            this.formAvulsa.preload = true

            axios
                .post(`${URL_ADMIN}/admissao/admissao`, this.formAvulsa)
                .then((response) => {
                    if (response.status === 201) {
                        this.formAvulsa.preload = false
                        this.formAvulsa.cadastrado = true
                        this.atualizar()
                    }
                })
                .catch((error) => (this.formAvulsa.preload = false))
        },

        formCadastraMassa() {
            this.form_massa = _.cloneDeep(this.form_massaDefault) //copia

            formReset()
            setupCampo()
        },

        CadastraMassa() {
            formReset()

            $('#janelaAdmissaoMassa :input:visible:enabled').trigger('blur')
            if ($('#janelaAdmissaoMassa :input:visible:enabled.is-invalid').length) {
                mostraErro('', 'Verifique os erros')
                return false
            }

            this.form_massa.preload = true
            this.form_massa.selecionados = this.selecionados

            axios
                .post(`${URL_ADMIN}/admissao/cadastra-massa`, this.form_massa)
                .then((response) => {
                    if (response.status === 201) {
                        this.form_massa.preload = false
                        this.form_massa.cadastrado = true
                        this.$refs.janelaAdmissaoMassa?.fecharModal()
                        this.atualizar()
                    }
                })
                .catch((error) => (this.form_massa.preload = false))
        },

        //GERAL
        resetaCampo() {
            if (this.controle.dados.autocomplete_label_anterior !== this.controle.dados.autocomplete_label) {
                this.controle.dados.autocomplete_label_anterior = ''
                this.controle.dados.autocomplete_label = ''
                this.controle.dados.campoVaga = ''
                this.atualizar()
            }
        },

        selecionaVaga(obj) {
            this.controle.dados.campoVaga = obj.id
            this.controle.dados.autocomplete_label = obj.label
            this.controle.dados.autocomplete_label_anterior = obj.label
            this.atualizar()
        },

        resetaCampoCliente() {
            if (this.controle.dados.autocomplete_label_cliente_anterior !== this.controle.dados.autocomplete_label_cliente) {
                this.controle.dados.autocomplete_label_cliente_anterior = ''
                this.controle.dados.autocomplete_label_cliente = ''
                this.controle.dados.campoCliente = ''
            }
        },

        selecionaCliente(obj) {
            this.controle.dados.campoCliente = obj.id
            this.controle.dados.autocomplete_label_cliente = obj.label
            this.controle.dados.autocomplete_label_cliente_anterior = obj.label
        },

        //Form Normal
        formEntrevistar(id) {
            Object.assign(this.form, this.formDefault)
            this.formulario_open = 'Comum'

            this.form.id = id
            this.cadastrado = false
            this.atualizado = false
            this.cadastrando = false

            this.preload = true
            this.preloadForm = true

            this.tituloJanela = `#${id}`

            formReset()
            axios
                .get(`${URL_ADMIN}/admissao/admissao/${id}/editar`)
                .then((response) => {
                    let data = response.data
                    this.buscaProjeto(data.feedback.vagas_abertas_id)

                    let admissao = data.feedback.admissao

                    if (!data.feedback.parecer_tecnica) {
                        data.feedback.parecer_tecnica = {
                            indicado_area: ''
                        }
                    }

                    if (!data.feedback.banco_conta) {
                        data.feedback.banco_conta = {
                            banco: 'Banco do Brasil',
                            agencia: '',
                            conta: '',
                            pix: false,
                            tipochavepix: '',
                            chavepix: ''
                        }
                    }

                    Object.assign(this.form, data.feedback)

                    //Se não tiver parecer_rh
                    this.form.admissao = admissao ? admissao : _.cloneDeep(this.formDefault.admissao)

                    this.form.parecer_rh.indicado_por = data.feedback.parecer_rh ? data.feedback.parecer_rh.indicado_por : ''
                    this.form.parecer_rh.calca = data.feedback.parecer_rh ? data.feedback.parecer_rh.calca : ''
                    this.form.parecer_rh.bota = data.feedback.parecer_rh ? data.feedback.parecer_rh.bota : ''
                    this.form.parecer_rh.camisa_protecao = data.feedback.parecer_rh ? data.feedback.parecer_rh.camisa_protecao : ''
                    this.form.parecer_rh.camisa_meia = data.feedback.parecer_rh ? data.feedback.parecer_rh.camisa_meia : ''
                    this.form.admissao.area_etiqueta_id = admissao.area_etiqueta_id == null ? '' : admissao.area_etiqueta_id
                    this.form.curriculo.pcd = data.feedback.curriculo.pcd ?? 'false'
                    this.form.curriculo.formacao = data.feedback.curriculo.formacao ?? ''

                    this.form.vaga_projeto_id = !data.feedback.vaga_projeto_id ? '' : data.feedback.vaga_projeto_id
                    this.form.parecer_rh.indicacao = !data.feedback.parecer_rh.indicacao ? '' : data.feedback.parecer_rh.indicacao

                    if (!admissao.dados_admissoes) {
                        this.form.admissao.dados_admissoes = {
                            ctps_numero: '',
                            ctps_serie: '',
                            ctps_data_emissao: '',
                            titulo_eleitor_numero: '',
                            titulo_eleitor_sessao: '',
                            titulo_eleitor_zona: ''
                        }
                    }

                    if (!admissao.ultimo_aso) {
                        this.form.admissao.ultimo_aso = {
                            data_realizacao: ''
                        }
                    }

                    this.tituloJanela = `#${data.feedback.id} Entrevista - ${data.feedback.curriculo.nome}`
                    this.cadastrando = true
                    this.preload = false
                })
                .catch((error) => {
                    this.preload = false
                })
        },

        alterar() {
            if (this.visualizar) {
                return false
            }

            if (!this.exigirCombobox(this.formCurriculoPcdCombo, 'adm-pcd', { toastMsg: 'Selecione a Cota PCD' })) {
                return false
            }
            if (!this.exigirCombobox(this.form.curriculo.formacao, 'adm-formacao', { toastMsg: 'Selecione a formação' })) {
                return false
            }
            const telefones = this.$refs.telefonesModal
            if (telefones && typeof telefones.validarCampos === 'function' && !telefones.validarCampos()) {
                return false
            }
            const endereco = this.$refs.enderecoModal
            if (endereco && typeof endereco.validarCampos === 'function' && !endereco.validarCampos()) {
                return false
            }
            const formRi = this.$refs.formResultadoIntegradoModal
            if (formRi && typeof formRi.validarCampos === 'function' && !formRi.validarCampos()) {
                return false
            }
            const formAdm = this.$refs.formAdmissaoModal
            if (formAdm && typeof formAdm.validarCampos === 'function' && !formAdm.validarCampos()) {
                return false
            }
            const dependentes = this.$refs.dependentesModal
            if (dependentes && typeof dependentes.validarCampos === 'function' && !dependentes.validarCampos()) {
                return false
            }
            const dadosBancarios = this.$refs.dadosBancariosModal
            if (dadosBancarios && typeof dadosBancarios.validarCampos === 'function' && !dadosBancarios.validarCampos()) {
                return false
            }

            this.validaBlurNoModal('#janelaCadastrar')
            $('#janelaCadastrar :input:visible:enabled').trigger('blur')
            if (this.temErroValidacaoModal('#janelaCadastrar')) {
                toastr.error('Verifique os campos', 'Atenção!')
                return false
            }

            this.preload = true

            axios
                .put(`${URL_ADMIN}/admissao/admissao/${this.form.id}`, this.form)
                .then((response) => {
                    this.preload = false
                    this.atualizado = true
                    this && this.$refs && this.$refs.componente && this.$refs.componente.buscar ? this.$refs.componente.buscar() : null
                })
                .catch((error) => {
                    this.preload = false
                })
        },
        apagar() {
            this.erros = []
            this.form._method = 'DELETE'
            this.preload = true

            $.post(`${URL_ADMIN}/admissao/admissao/${this.form.id}`, this.form)
                .done((data) => {
                    this.preload = false
                    this.apagado = true
                    this.atualizar()
                })
                .fail((data) => {
                    this.preload = false
                    this.erros = data.erros
                    mostraErro(data.responseJSON)
                })
        },

        listaVagas() {
            this.preload = true
            axios
                .get(`${URL_PUBLICO}/lista-vagas`)
                .then((res) => {
                    this.preload = false
                    this.vagas = res.data.areas
                })
                .catch((err) => {
                    this.preload = false
                })
        },

        janelaConfirmar(id) {
            this.form.id = id
            this.apagado = false

            this.preload = false
        },
        carregou(dados) {
            this.lista = (dados.itens || []).map((item) => {
                item._foto3x4Ready = false
                return item
            })
            this.listaStatusAdmissao = dados.status_admissao
            this.listaTipoAdmissao = dados.tipos_admissao
            this.editando = dados.admissao_processo_dados_editar
            this.lista_sexos = dados.lista_sexos
            this.lista_estados_civis = dados.lista_estados_civis
            this.padroes_treinamento = dados.padroes_treinamento || []
            this.selecionaTudo = this.tudoMarcado
            this.permissoes = dados.permissoes
            this.lista_ccs = dados.cc
            if (!this.AUTENTICADO.temFilial) {
                this.controle.dados.campoCnpj = Object.keys(dados.cc.cnpjs)[0]
            }
            this.controle.carregando = false
        },
        carregando() {
            this.controle.carregando = true
        },
        abrirFiltrosAvancadosSeNecessario() {
            if (this.totalFiltrosAtivosAvancados > 0) {
                this.filtrosAvancadosAbertos = true
            }
        },
        atualizar() {
            this.syncUrlFiltros()
            this.$refs && this && this && this.$refs && this.$refs.componente && (this.$refs.componente.atual = 1)
            this && this.$refs && this.$refs.componente && this.$refs.componente.buscar ? this.$refs.componente.buscar() : null
        },
        urlParamGet() {
            const urlParams = new URLSearchParams(window.location.search)
            if (urlParams.get('page')) {
                const p = parseInt(urlParams.get('page'), 10)
                if (p >= 1) this.controle.dados.page = p
            }
            if (urlParams.get('pages')) {
                const pp = parseInt(urlParams.get('pages'), 10)
                if ([10, 20, 50, 100].indexOf(pp) >= 0) this.controle.dados.pages = pp
            }
            if (urlParams.get('campoBusca')) this.controle.dados.campoBusca = urlParams.get('campoBusca')
            if (urlParams.get('campoCPF')) this.controle.dados.campoCPF = urlParams.get('campoCPF')
            if (urlParams.get('campoCliente')) this.controle.dados.campoCliente = urlParams.get('campoCliente')
            if (urlParams.get('campoVaga')) this.controle.dados.campoVaga = urlParams.get('campoVaga')
            if (urlParams.get('campoStatusAdmissao')) this.controle.dados.campoStatusAdmissao = urlParams.get('campoStatusAdmissao')
            if (urlParams.get('campoTipoAdmissao')) this.controle.dados.campoTipoAdmissao = urlParams.get('campoTipoAdmissao')
            if (urlParams.get('campoUf')) this.controle.dados.campoUf = urlParams.get('campoUf')
            if (urlParams.get('campoCnpj')) this.controle.dados.campoCnpj = urlParams.get('campoCnpj')
            if (urlParams.get('campoCentroCusto')) this.controle.dados.campoCentroCusto = urlParams.get('campoCentroCusto')
            const fp = urlParams.get('filtroPeriodo')
            if (fp === '1' || fp === 'true') this.controle.dados.filtroPeriodo = true
            if (urlParams.get('dataInicio')) this.controle.dados.dataInicio = urlParams.get('dataInicio')
            if (urlParams.get('dataFim')) this.controle.dados.dataFim = urlParams.get('dataFim')
            const fa = urlParams.get('filtroAso')
            if (fa === '1' || fa === 'true') this.controle.dados.filtroAso = true
            if (urlParams.get('dataInicioAso')) this.controle.dados.dataInicioAso = urlParams.get('dataInicioAso')
            if (urlParams.get('dataFimAso')) this.controle.dados.dataFimAso = urlParams.get('dataFimAso')
            const fda = urlParams.get('filtroDataAdmissao')
            if (fda === '1' || fda === 'true') this.controle.dados.filtroDataAdmissao = true
            if (urlParams.get('dataInicioAdmissao')) this.controle.dados.dataInicioAdmissao = urlParams.get('dataInicioAdmissao')
            if (urlParams.get('dataFimAdmissao')) this.controle.dados.dataFimAdmissao = urlParams.get('dataFimAdmissao')
            const cd = urlParams.get('campoDemitido')
            if (cd === '1' || cd === 'true') this.controle.dados.campoDemitido = true
            if (cd === '0' || cd === 'false') this.controle.dados.campoDemitido = false
        },
        syncUrlFiltros() {
            const d = this.controle.dados
            const atual = this.$refs.componente && this.$refs.componente.atual ? this.$refs.componente.atual : 1
            const params = {}
            if (atual > 1) params.page = atual
            if (d.pages && d.pages !== 20) params.pages = d.pages
            if (d.campoBusca) params.campoBusca = d.campoBusca
            if (d.campoCPF) params.campoCPF = d.campoCPF
            if (d.campoCliente) params.campoCliente = d.campoCliente
            if (d.campoVaga) params.campoVaga = d.campoVaga
            if (d.campoStatusAdmissao) params.campoStatusAdmissao = d.campoStatusAdmissao
            if (d.campoTipoAdmissao) params.campoTipoAdmissao = d.campoTipoAdmissao
            if (d.campoUf) params.campoUf = d.campoUf
            if (d.campoCnpj) params.campoCnpj = d.campoCnpj
            if (d.campoCentroCusto) params.campoCentroCusto = d.campoCentroCusto
            if (d.filtroPeriodo) params.filtroPeriodo = 1
            if (d.filtroPeriodo && d.dataInicio) params.dataInicio = d.dataInicio
            if (d.filtroPeriodo && d.dataFim) params.dataFim = d.dataFim
            if (d.filtroAso) params.filtroAso = 1
            if (d.filtroAso && d.dataInicioAso) params.dataInicioAso = d.dataInicioAso
            if (d.filtroAso && d.dataFimAso) params.dataFimAso = d.dataFimAso
            if (d.filtroDataAdmissao) params.filtroDataAdmissao = 1
            if (d.filtroDataAdmissao && d.dataInicioAdmissao) params.dataInicioAdmissao = d.dataInicioAdmissao
            if (d.filtroDataAdmissao && d.dataFimAdmissao) params.dataFimAdmissao = d.dataFimAdmissao
            if (d.campoDemitido) params.campoDemitido = 1
            const qs = new URLSearchParams(params).toString()
            const url = qs ? `${window.location.pathname}?${qs}` : window.location.pathname
            window.history.replaceState({}, '', url)
        }
    }
})

registerGlobals(app)
app.mount('#app')
