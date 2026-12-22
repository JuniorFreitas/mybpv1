import { createApp } from 'vue'
import { registerGlobals } from '../../../registerGlobals'
import EmpresaTemporaria from '../../../components/cadastros/empresatemporaria/EmpresaTemporaria'

const app = createApp({
    // Nome diferente do componente usado: com o mesmo nome, o Vue renderiza a própria raiz sem fim.
    name: 'EmpresaTemporariaPagina',
    data() {
        return {}
    },
    components: {
        EmpresaTemporaria
    }
})

registerGlobals(app)
app.mount('#app')
