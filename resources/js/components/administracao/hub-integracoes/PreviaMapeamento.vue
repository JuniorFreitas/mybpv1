<template>
    <div class="card shadow-sm border">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <div>
                <strong>Prévia e Mapeamento de Registros Importados</strong>
                <div class="small text-muted">
                    Área de staging isolada por cliente (retenção padrão 7 dias). Cadastros do MyBP não são criados nem sobrescritos automaticamente.
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" @click="$emit('refresh')">
                Atualizar
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Origem</th>
                        <th>Tipo</th>
                        <th>ID Externo</th>
                        <th>Nome / Descrição</th>
                        <th>Documento (mascarado)</th>
                        <th>Status Mapeamento</th>
                        <th>ID Interno</th>
                        <th v-if="canManage" class="text-right">Decisão Humana</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="items.length === 0">
                        <td :colspan="canManage ? 8 : 7" class="text-center text-muted py-4">
                            Nenhum registro em prévia disponível.
                        </td>
                    </tr>
                    <tr v-for="item in items" :key="item.id">
                        <td><span class="badge badge-light border">{{ item.source_origin }}</span></td>
                        <td>{{ item.resource_type }}</td>
                        <td><code>{{ item.external_id }}</code></td>
                        <td>{{ item.display_name || '-' }}</td>
                        <td>{{ item.document_masked || '-' }}</td>
                        <td>
                            <mybp-status-badge
                                :texto="item.mapping_status"
                                :variante="mappingVariant(item.mapping_status)"
                            />
                        </td>
                        <td>{{ item.internal_id || '-' }}</td>
                        <td v-if="canManage" class="text-right text-nowrap">
                            <template v-if="findMapping(item)">
                                <input
                                    v-model.number="linkInputs[findMapping(item).id]"
                                    type="number"
                                    min="1"
                                    placeholder="ID MyBP"
                                    class="form-control form-control-sm d-inline-block mr-1"
                                    style="width: 95px;"
                                >
                                <button
                                    type="button"
                                    class="btn btn-xs btn-success mr-1"
                                    @click="resolve(findMapping(item), 'linked')"
                                >
                                    Vincular
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-xs btn-outline-secondary"
                                    @click="resolve(findMapping(item), 'ignored')"
                                >
                                    Ignorar
                                </button>
                            </template>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

<script setup>
import { reactive } from 'vue'
import MybpStatusBadge from '../../ui/MybpStatusBadge.vue'

const props = defineProps({
    items: { type: Array, required: true },
    mappings: { type: Array, required: true },
    canManage: { type: Boolean, default: false }
})

const emit = defineEmits(['refresh', 'resolve-mapping'])
const linkInputs = reactive({})

function findMapping(item) {
    return props.mappings.find(
        (m) =>
            m.connection_id === item.connection_id &&
            m.resource_type === item.resource_type &&
            m.external_id === item.external_id
    )
}

function resolve(mapping, status) {
    emit('resolve-mapping', {
        mappingId: mapping.id,
        status,
        internal_id: status === 'linked' ? Number(linkInputs[mapping.id] || 0) : null
    })
}

function mappingVariant(status) {
    const map = {
        pending_review: 'pendente',
        linked: 'aprovado',
        conflict: 'reprovado',
        ignored: 'neutro'
    }
    return map[status] || 'neutro'
}
</script>
