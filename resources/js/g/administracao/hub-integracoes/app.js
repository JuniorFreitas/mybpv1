import { createApp } from 'vue'
import { registerGlobals } from '../../../registerGlobals'
import HubIntegracoes from '../../../components/administracao/hub-integracoes/HubIntegracoes.vue'

const app = createApp({
    components: {
        HubIntegracoes
    }
})

registerGlobals(app)
app.mount('#app')
