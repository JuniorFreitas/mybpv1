import axios from 'axios'

const BASE_URL = '/g/administracao/hub-integracoes'

export const integrationHubService = {
    async fetchCatalog() {
        const { data } = await axios.get(`${BASE_URL}/catalogo`)
        return data
    },

    async ensureConnection(providerCode) {
        const { data } = await axios.post(`${BASE_URL}/providers/${providerCode}/conexao`)
        return data
    },

    async fetchConnection(connectionId) {
        const { data } = await axios.get(`${BASE_URL}/conexoes/${connectionId}`)
        return data
    },

    async storeCredentials(connectionId, payload) {
        const { data } = await axios.put(`${BASE_URL}/conexoes/${connectionId}/credenciais`, payload)
        return data
    },

    async toggleConnection(connectionId, enabled) {
        const { data } = await axios.put(`${BASE_URL}/conexoes/${connectionId}/status`, { enabled })
        return data
    },

    async configureFeature(connectionId, payload) {
        const { data } = await axios.put(`${BASE_URL}/conexoes/${connectionId}/capacidades`, payload)
        return data
    },

    async testConnection(connectionId) {
        const { data } = await axios.post(`${BASE_URL}/conexoes/${connectionId}/testar`)
        return data
    },

    async triggerSync(connectionId, operation) {
        const { data } = await axios.post(`${BASE_URL}/conexoes/${connectionId}/sincronizar`, { operation })
        return data
    },

    async fetchExecutions(params = {}) {
        const { data } = await axios.get(`${BASE_URL}/execucoes`, { params })
        return data
    },

    async fetchExecutionDetail(executionId) {
        const { data } = await axios.get(`${BASE_URL}/execucoes/${executionId}`)
        return data
    },

    async retryExecution(executionId) {
        const { data } = await axios.post(`${BASE_URL}/execucoes/${executionId}/reprocessar`)
        return data
    },

    async fetchPreview(params = {}) {
        const { data } = await axios.get(`${BASE_URL}/previa`, { params })
        return data
    },

    async resolveMapping(mappingId, payload) {
        const { data } = await axios.put(`${BASE_URL}/mapeamentos/${mappingId}`, payload)
        return data
    }
}
