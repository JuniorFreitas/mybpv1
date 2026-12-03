<template>
    <div class="row">
        <div
            v-for="provider in providers"
            :key="provider.code"
            class="col-lg-6 mb-3"
        >
            <div class="card h-100 shadow-sm border">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h5 class="card-title mb-1">{{ provider.name }}</h5>
                            <code class="small text-muted">{{ provider.code }}</code>
                        </div>
                        <mybp-status-badge
                            :texto="statusLabel(provider.connection ? provider.connection.status : 'not_configured')"
                            :variante="statusVariant(provider.connection ? provider.connection.status : 'not_configured')"
                        />
                    </div>

                    <p class="text-muted small mb-3">{{ provider.description }}</p>

                    <div
                        v-if="provider.homologation_status === 'pending_discovery'"
                        class="alert alert-warning py-2 px-3 small mb-3"
                    >
                        <strong>POC E0 pendente:</strong> conector bloqueado até autorização oficial e validação de contrato com o fornecedor.
                    </div>
                    <div
                        v-else-if="provider.homologation_status === 'simulated_only'"
                        class="alert alert-info py-2 px-3 small mb-3"
                    >
                        <strong>Ambiente simulado:</strong> utilizado para validação de fluxo, filas, prévia e mapeamento sem acesso externo real.
                    </div>

                    <div class="mb-3">
                        <div class="small font-weight-bold text-uppercase text-muted mb-1">Capacidades</div>
                        <ul class="list-unstyled mb-0 small">
                            <li
                                v-for="(cap, op) in provider.capabilities || {}"
                                :key="op"
                                class="d-flex justify-content-between align-items-center py-1 border-bottom"
                            >
                                <span>
                                    {{ cap.label || op }}
                                    <span class="text-muted">({{ cap.direction || 'pull' }})</span>
                                </span>
                                <span
                                    class="badge"
                                    :class="cap.supported ? 'badge-success' : 'badge-secondary'"
                                >
                                    {{ cap.supported ? 'Disponível' : 'Bloqueada' }}
                                </span>
                            </li>
                        </ul>
                    </div>

                    <div
                        v-if="provider.connection"
                        class="small text-muted mb-3"
                    >
                        <div>Último teste: <strong>{{ provider.connection.last_test_at_br || 'Nunca testado' }}</strong></div>
                        <div>Última sincronização bem-sucedida: <strong>{{ provider.connection.last_success_at_br || 'Nenhuma' }}</strong></div>
                    </div>

                    <div class="mt-auto d-flex justify-content-end">
                        <button
                            type="button"
                            class="btn btn-primary btn-sm"
                            :disabled="!provider.enabled || (!canManage && !provider.connection)"
                            @click="$emit('select-provider', provider)"
                        >
                            {{ provider.connection ? 'Gerenciar conexão' : 'Configurar fornecedor' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import MybpStatusBadge from '../../ui/MybpStatusBadge.vue'

defineProps({
    providers: { type: Array, required: true },
    canManage: { type: Boolean, default: false }
})

defineEmits(['select-provider'])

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
