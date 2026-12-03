<template>
    <div v-if="connection" class="row">
        <div class="col-lg-5 mb-3">
            <div class="card shadow-sm border">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <strong>Conexão: {{ provider?.name || connection.provider?.name }}</strong>
                    <mybp-status-badge
                        :texto="statusLabel(connection.status)"
                        :variante="statusVariant(connection.status)"
                    />
                </div>
                <div class="card-body">
                    <div class="small text-muted mb-3">
                        <div>Versão da configuração: <strong>v{{ connection.config_version }}</strong></div>
                        <div>Credenciais cadastradas: <strong>{{ connection.has_credentials ? `Sim (v${connection.credential_version})` : 'Não' }}</strong></div>
                        <div>Último teste: <strong>{{ connection.last_test_at_br || 'Nunca' }}</strong></div>
                        <div>Última sincronização com sucesso: <strong>{{ connection.last_success_at_br || 'Nenhuma' }}</strong></div>
                        <div v-if="connection.last_test_error" class="text-danger mt-1">
                            Erro do último teste: {{ connection.last_test_error }}
                        </div>
                    </div>

                    <div class="alert alert-light border small mb-3">
                        <strong>Processamento assíncrono:</strong> testes de conexão e sincronizações são enfileirados em background.
                        O status <em>Conectado</em> refere-se ao teste e não implica sucesso da última sincronização.
                    </div>

                    <form v-if="canManage" @submit.prevent="submitCredentials">
                        <h6 class="font-weight-bold mb-2">Credenciais (write-only)</h6>
                        <p class="small text-muted mb-2">
                            Por segurança, a senha é gravada no SSM Parameter Store e nunca volta a ser exibida após salva.
                        </p>
                        <div class="form-group mb-2">
                            <label class="small mb-1">Usuário <span class="text-danger">*</span></label>
                            <input
                                v-model.trim="credForm.username"
                                type="text"
                                class="form-control form-control-sm"
                                autocomplete="off"
                                required
                            >
                        </div>
                        <div class="form-group mb-3">
                            <label class="small mb-1">Senha <span class="text-danger">*</span></label>
                            <input
                                v-model="credForm.password"
                                type="password"
                                class="form-control form-control-sm"
                                autocomplete="new-password"
                                required
                            >
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm mr-2" :disabled="busy">
                            {{ connection.has_credentials ? 'Substituir credenciais' : 'Salvar credenciais' }}
                        </button>
                        <button
                            type="button"
                            class="btn btn-outline-info btn-sm"
                            :disabled="busy || !connection.has_credentials || !supports('connection.test')"
                            @click="$emit('test-connection', connection.id)"
                        >
                            Testar conexão (assíncrono)
                        </button>
                    </form>

                    <hr>

                    <div v-if="canManage" class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="font-weight-bold small">Ativação da conexão</div>
                            <div class="small text-muted">
                                {{ connection.enabled ? 'Conexão ativa para sincronizações' : 'Conexão desabilitada (padrão seguro)' }}
                            </div>
                        </div>
                        <button
                            type="button"
                            class="btn btn-sm"
                            :class="connection.enabled ? 'btn-outline-danger' : 'btn-success'"
                            :disabled="busy || (!connection.enabled && !connection.has_credentials)"
                            @click="$emit('toggle-connection', { id: connection.id, enabled: !connection.enabled })"
                        >
                            {{ connection.enabled ? 'Desabilitar' : 'Habilitar conexão' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7 mb-3">
            <div class="card shadow-sm border">
                <div class="card-header bg-white">
                    <strong>Capacidades, Direção e Frequência</strong>
                </div>
                <div class="card-body">
                    <div
                        v-for="(cap, operation) in dataCapabilities"
                        :key="operation"
                        class="border rounded p-3 mb-2"
                    >
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <strong>{{ cap.label || operation }}</strong>
                                <span class="badge badge-light border ml-1">{{ operation }}</span>
                                <span class="badge badge-info ml-1">Somente leitura (pull)</span>
                            </div>
                            <span
                                class="badge"
                                :class="cap.supported ? 'badge-success' : 'badge-secondary'"
                            >
                                {{ cap.supported ? 'Suportada' : 'Indisponível' }}
                            </span>
                        </div>

                        <p v-if="!cap.supported && cap.reason" class="small text-warning mb-2">
                            {{ cap.reason }}
                        </p>

                        <div class="form-row align-items-end">
                            <div class="col-md-4 mb-2 mb-md-0">
                                <label class="small mb-1">Frequência (min)</label>
                                <input
                                    v-model.number="featureDrafts[operation].interval_minutes"
                                    type="number"
                                    min="15"
                                    max="1440"
                                    class="form-control form-control-sm"
                                    :disabled="!canManage || !cap.supported || busy"
                                >
                            </div>
                            <div class="col-md-4 mb-2 mb-md-0">
                                <div class="custom-control custom-switch">
                                    <input
                                        :id="`switch-${operation}`"
                                        v-model="featureDrafts[operation].enabled"
                                        type="checkbox"
                                        class="custom-control-input"
                                        :disabled="!canManage || !cap.supported || busy"
                                    >
                                    <label class="custom-control-label small" :for="`switch-${operation}`">
                                        {{ featureDrafts[operation].enabled ? 'Habilitada' : 'Desabilitada' }}
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 text-md-right">
                                <button
                                    v-if="canManage"
                                    type="button"
                                    class="btn btn-sm btn-outline-primary mr-1"
                                    :disabled="!cap.supported || busy"
                                    @click="saveFeature(operation)"
                                >
                                    Salvar
                                </button>
                                <button
                                    v-if="canOperate"
                                    type="button"
                                    class="btn btn-sm btn-primary"
                                    :disabled="!cap.supported || !connection.enabled || !isFeatureSavedEnabled(operation) || busy"
                                    @click="$emit('trigger-sync', { id: connection.id, operation })"
                                >
                                    Sincronizar agora
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, reactive, watch } from 'vue'
import MybpStatusBadge from '../../ui/MybpStatusBadge.vue'

const props = defineProps({
    provider: { type: Object, default: null },
    connection: { type: Object, default: null },
    canManage: { type: Boolean, default: false },
    canOperate: { type: Boolean, default: false },
    busy: { type: Boolean, default: false }
})

const emit = defineEmits([
    'store-credentials',
    'toggle-connection',
    'configure-feature',
    'test-connection',
    'trigger-sync'
])

const credForm = reactive({ username: '', password: '' })
const featureDrafts = reactive({})

const capabilities = computed(() => props.provider?.capabilities || props.connection?.provider?.capabilities || {})

const dataCapabilities = computed(() => {
    const out = {}
    Object.entries(capabilities.value).forEach(([op, cap]) => {
        if (op !== 'connection.test') {
            out[op] = cap
        }
    })
    return out
})

watch(
    () => [props.connection, props.provider],
    () => {
        const savedList = props.connection?.features || []
        Object.entries(dataCapabilities.value).forEach(([op, cap]) => {
            const existing = savedList.find((f) => f.operation === op)
            featureDrafts[op] = {
                enabled: existing ? Boolean(existing.enabled) : false,
                interval_minutes: existing ? existing.interval_minutes : (cap.default_interval_minutes || 30)
            }
        })
    },
    { immediate: true, deep: true }
)

function supports(op) {
    return Boolean(capabilities.value?.[op]?.supported)
}

function isFeatureSavedEnabled(op) {
    const existing = (props.connection?.features || []).find((f) => f.operation === op)
    return Boolean(existing && existing.enabled)
}

function submitCredentials() {
    emit('store-credentials', {
        id: props.connection.id,
        username: credForm.username,
        password: credForm.password
    })
    credForm.username = ''
    credForm.password = ''
}

function saveFeature(operation) {
    const draft = featureDrafts[operation]
    emit('configure-feature', {
        id: props.connection.id,
        operation,
        enabled: draft.enabled,
        direction: 'pull',
        interval_minutes: draft.interval_minutes
    })
}

function statusLabel(status) {
    const map = {
        not_configured: 'Não configurado',
        disabled: 'Desabilitado',
        pending_test: 'Aguardando teste',
        connected: 'Conectado',
        auth_failed: 'Falha de autenticação',
        attention_required: 'Atenção requerida'
    }
    return map[status] || status
}

function statusVariant(status) {
    const map = {
        not_configured: 'neutro',
        disabled: 'neutro',
        pending_test: 'pendente',
        connected: 'aprovado',
        auth_failed: 'reprovado',
        attention_required: 'extra'
    }
    return map[status] || 'neutro'
}
</script>
