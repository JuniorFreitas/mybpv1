import api from './api'
import { carregarUsuarioAutenticado } from '../usuarioAutenticado'

export const configService = {
  getAuth() {
    return carregarUsuarioAutenticado()
  },
  getWhatsappStatus() {
    return api
      .get('/configuracoes/whatsapp/status')
      .then((res) => res.data)
      .catch(() => null)
  },
}

export default configService
