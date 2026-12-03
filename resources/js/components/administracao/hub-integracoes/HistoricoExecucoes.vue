<template>
    <div class="card shadow-sm border">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
            <strong>Histórico de Execuções</strong>
            <div class="form-inline mybp-filtros-compactos">
                <select v-model="filters.status" class="form-control form-control-sm mr-2" @change="reload">
                    <option value="">Todos os status</option>
                    <option value="pending">Pendente</option>
                    <option value="running">Em execução</option>
                    <option value="retrying">Aguardando retry</option>
                    <option value="succeeded">Sucesso</option>
                    <option value="failed">Falha</option>
                    <option value="cancelled">Cancelada</option>
                </select>
                <select v-model="filters.operation" class="form-control form-control-sm mr-2" @change="reload">
                    <option value="">Todas operações</option>
                    <option value="connection.test">Teste de conexão</option>
                    <option value="employees.pull">Colaboradores</option>
                    <option value="attendance.pull">Registros de ponto</option>
                </select>
                <button type="button" class="btn btn-sm btn-outline-secondary" @click="reload">
                    Atualizar
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Status</th>
                        <th>Operação</th>
                        <th>Origem</th>
                        <th>Início</th>
                        <th>Duração</th>
                        <th>Contagens</th>
                        <th>Erro (sanitizado)</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="executions.length === 0">
                        <td colspan="8" class="text-center text-muted py-4">
                            Nenhuma execução registrada para os filtros selecionados.
                        </td>
                    </tr>
                    <tr v-for="exec in executions" :key="exec.id">
                        <td>
                            <mybp-status-badge
                                :texto="exec.status"
                                :variante="statusVariant(exec.status)"
                            />
                        </td>
                        <td>
                            <code>{{ exec.operation }}</code>
                            <div class="small text-muted">{{ exec.provider_code }}</div>
                        </td>
                        <td><span class="badge badge-light border">{{ exec.trigger }}</span></td>
                        <td class="small">{{ exec.started_at_br || exec.created_at_br }}</td>
                        <td class="small">{{ exec.duration_seconds !== null ? `${exec.duration_seconds}s` : '-' }}</td>
                        <td class="small">
                            Rec: {{ exec.items_received }} | Novos: {{ exec.items_created }} | Alt: {{ exec.items_updated }}
                        </td>
                        <td class="small text-danger" style="max-width: 240px;">
                            {{ exec.error_message || '-' }}
                        </td>
                        <td class="text-right text-nowrap">
                            <button
                                type="button"
                                class="btn btn-xs btn-outline-secondary mr-1"
                                @click="selected = exec"
                            >
                                Detalhes
                            </button>
                            <button
                                v-if="canOperate && exec.status === 'failed' && exec.retry_eligible"
                                type="button"
                                class="btn btn-xs btn-outline-primary"
                                @click="$emit('retry-execution', exec.id)"
                            >
                                Reprocessar
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="selected" class="card-footer bg-light small">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <strong>Detalhe da Execução: <code>{{ selected.id }}</code></strong>
                <button type="button" class="btn btn-xs btn-link" @click="selected = null">Fechar</button>
            </div>
            <div>Correlation ID: <code>{{ selected.correlation_id }}</code> | Tentativa: {{ selected.attempt }}/{{ selected.max_attempts }}</div>
            <div v-if="selected.error_code">Código: <code>{{ selected.error_code }}</code> ({{ selected.error_category }})</div>
        </div>
    </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import MybpStatusBadge from '../../ui/MybpStatusBadge.vue'

defineProps({
    executions: { type: Array, required: true },
    canOperate: { type: Boolean, default: false }
})

const emit = defineEmits(['filter-change', 'retry-execution'])

const filters = reactive({ status: '', operation: '' })
const selected = ref(null)

function reload() {
    emit('filter-change', { ...filters })
}

function statusVariant(status) {
    const map = {
        pending: 'pendente',
        running: 'gestor',
        retrying: 'extra',
        succeeded: 'aprovado',
        failed: 'reprovado',
        cancelled: 'neutro'
    }
    return map[status] || 'neutro'
}
</script>
