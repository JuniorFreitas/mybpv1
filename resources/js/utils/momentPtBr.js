/**
 * moment em português. No Vite os idiomas não vêm junto: sem este import o moment.locale('pt-BR')
 * não faz nada, e os formatos regionais (L) saem em inglês (mês/dia/ano).
 */
import moment from 'moment'
import 'moment/dist/locale/pt-br'

moment.locale('pt-br')

export default moment
