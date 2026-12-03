<template>
    <div class="integration-hub-container">
        <div
            v-if="!hubEnabled"
            class="alert alert-warning d-flex align-items-center justify-content-between"
        >
            <div>
                <strong>Módulo em modo dark-launch (feature flag desabilitada):</strong>
                você pode consultar o catálogo e configurar conexões, porém disparos de teste e sincronização permanecem pausados até a ativação controlada.
            </div>
        </div>

        <div v-if="feedback.message" class="alert" :class="`alert-${feedback.type}`">
            {{ feedback.message }}
        </div>

        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <a
                    href="javascript://"
                    class="nav-link"
                    :class="{ active: activeTab === 'catalog' }"
                    @click="activeTab = 'catalog'"
                >
                    Catálogo de Fornecedores
                </a>
            </li>
            <li class="nav-item">
                <a
                    href="javascript://"
                    class="nav-link"
                    :class="{ active: activeTab === 'connection', disabled: !selectedConnection }"
                    @click="selectedConnection && (activeTab = 'connection')"
                >
                    Conexão &amp; Capacidades
                </a>
            </li>
            <li class="nav-item">
                <a
                    href="javascript://"
                    class="nav-link"
                    :class="{ active: activeTab === 'history' }"
                    @click="openHistory"
                >
                    Histórico de Execuções
                </a>
            </li>
            <li class="nav-item">
                <a
                    href="javascript://"
                    class="nav-link"
                    :class="{ active: activeTab === 'preview' }"
                    @click="openPreview"
                >
                    Prévia &amp; Mapeamento
                </a>
            </li>
        </ul>

        <catalogo-providers
            v-if="activeTab === 'catalog'"
            :providers="providers"
            :can-manage="canManage"
            @select-provider="selectProvider"
        />

        <conexao-detalhe
            v-if="activeTab === 'connection'"
            :provider="selectedProvider"
            :connection="selectedConnection"
            :can-manage="canManage"
            :can-operate="canOperate"
            :busy="busy"
            @store-credentials="handleStoreCredentials"
            @toggle-connection="handleToggleConnection"
            @configure-feature="handleConfigureFeature"
            @test-connection="handleTestConnection"
            @trigger-sync="handleTriggerSync"
        />

        <historico-execucoes
            v-if="activeTab === 'history'"
            :executions="executions"
            :can-operate="canOperate"
            @filter-change="loadExecutions"
            @retry-execution="handleRetryExecution"
        />

        <previa-mapeamento
            v-if="activeTab === 'preview'"
            :items="previewItems"
            :mappings="mappings"
            :can-manage="canManage"
            @refresh="loadPreview"
            @resolve-mapping="handleResolveMapping"
        />
    </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { integrationHubService } from '../../../services/integrationHub'
import CatalogoProviders from './CatalogoProviders.vue'
import ConexaoDetalhe from './ConexaoDetalhe.vue'
import HistoricoExecucoes from './HistoricoExecucoes.vue'
import PreviaMapeamento from './PreviaMapeamento.vue'

const props = defineProps({
    initialHubEnabled: { type: Boolean, default: false },
    canManage: { type: Boolean, default: false },
    canOperate: { type: Boolean, default: false }
})

const hubEnabled = ref(props.initialHubEnabled)
const activeTab = ref('catalog')
const busy = ref(false)
const providers = ref([])
const selectedProvider = ref(null)
const selectedConnection = ref(null)
const executions = ref([])
const previewItems = ref([])
const mappings = ref([])
const feedback = reactive({ type: 'info', message: '' })

function notify(type, message) {
    feedback.type = type
    feedback.message = message
}

function extractError(err) {
    return err?.response?.data?.msg || err?.response?.data?.message || 'Erro ao processar operação.'
}

async function loadCatalog() {
    try {
        const res = await integrationHubService.fetchCatalog()
        hubEnabled.value = Boolean(res.hub_enabled)
        providers.value = res.providers || []

        if (selectedProvider.value) {
            const refreshed = providers.value.find((p) => p.code === selectedProvider.value.code)
            if (refreshed) {
                selectedProvider.value = refreshed
                selectedConnection.value = refreshed.connection
            }
        }
    } catch (err) {
        notify('danger', extractError(err))
    }
}

async function selectProvider(provider) {
    selectedProvider.value = provider
    if (provider.connection) {
        selectedConnection.value = provider.connection
        activeTab.value = 'connection'
        return
    }
    busy.value = true
    try {
        const res = await integrationHubService.ensureConnection(provider.code)
        selectedConnection.value = res.connection
        await loadCatalog()
        activeTab.value = 'connection'
    } catch (err) {
        notify('danger', extractError(err))
    } finally {
        busy.value = false
    }
}

async function handleStoreCredentials({ id, username, password }) {
    busy.value = true
    try {
        const res = await integrationHubService.storeCredentials(id, { username, password })
        selectedConnection.value = res.connection
        await loadCatalog()
        notify('success', res.msg || 'Credenciais atualizadas com segurança.')
    } catch (err) {
        notify('danger', extractError(err))
    } finally {
        busy.value = false
    }
}

async function handleToggleConnection({ id, enabled }) {
    busy.value = true
    try {
        const res = await integrationHubService.toggleConnection(id, enabled)
        selectedConnection.value = res.connection
        await loadCatalog()
        notify('success', enabled ? 'Conexão habilitada.' : 'Conexão desabilitada e versão de configuração invalidada.')
    } catch (err) {
        notify('danger', extractError(err))
    } finally {
        busy.value = false
    }
}

async function handleConfigureFeature(payload) {
    busy.value = true
    try {
        await integrationHubService.configureFeature(payload.id, payload)
        await loadCatalog()
        notify('success', `Capacidade ${payload.operation} salva.`)
    } catch (err) {
        notify('danger', extractError(err))
    } finally {
        busy.value = false
    }
}

async function handleTestConnection(connectionId) {
    busy.value = true
    try {
        const res = await integrationHubService.testConnection(connectionId)
        await loadCatalog()
        notify('info', `${res.msg} Execution ID: ${res.execution_id}`)
    } catch (err) {
        notify('danger', extractError(err))
    } finally {
        busy.value = false
    }
}

async function handleTriggerSync({ id, operation }) {
    busy.value = true
    try {
        const res = await integrationHubService.triggerSync(id, operation)
        notify('info', `${res.msg} Execution ID: ${res.execution_id}`)
    } catch (err) {
        notify('danger', extractError(err))
    } finally {
        busy.value = false
    }
}

async function loadExecutions(filters = {}) {
    try {
        const res = await integrationHubService.fetchExecutions(filters)
        executions.value = res.executions?.data || []
    } catch (err) {
        notify('danger', extractError(err))
    }
}

async function openHistory() {
    activeTab.value = 'history'
    await loadExecutions()
}

async function handleRetryExecution(executionId) {
    try {
        const res = await integrationHubService.retryExecution(executionId)
        notify('info', `${res.msg} Nova execução: ${res.execution_id}`)
        await loadExecutions()
    } catch (err) {
        notify('danger', extractError(err))
    }
}

async function loadPreview() {
    try {
        const res = await integrationHubService.fetchPreview()
        previewItems.value = res.items?.data || []
        mappings.value = res.mappings || []
    } catch (err) {
        notify('danger', extractError(err))
    }
}

async function openPreview() {
    activeTab.value = 'preview'
    await loadPreview()
}

async function handleResolveMapping({ mappingId, status, internal_id }) {
    try {
        await integrationHubService.resolveMapping(mappingId, { status, internal_id })
        notify('success', 'Mapeamento atualizado.')
        await loadPreview()
    } catch (err) {
        notify('danger', extractError(err))
    }
}

onMounted(() => {
    loadCatalog()
})
</script>
