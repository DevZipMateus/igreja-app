import { Calendar, MapPin, Clock } from 'lucide-react'
import { format, isFuture, isToday } from 'date-fns'
import { ptBR } from 'date-fns/locale'
import type { Agenda } from '@/types'

interface AgendaItemProps {
  agenda: Agenda
  isFirst?: boolean
}

export default function AgendaItem({ agenda, isFirst = false }: AgendaItemProps) {
  const dataEvento = new Date(agenda.data_evento)
  const eHoje = isToday(dataEvento)
  const eFuturo = isFuture(dataEvento)
  const isProximo = isFirst && eFuturo

  return (
    <div className={`relative flex gap-4 pb-6 last:pb-0 ${isProximo ? 'opacity-100' : 'opacity-90'}`}>
      {/* Timeline dot */}
      <div className="flex flex-col items-center">
        <div
          className={`w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0 shadow-sm ${
            eHoje
              ? 'bg-gold-500 text-white'
              : isProximo
              ? 'bg-primary-700 text-white'
              : 'bg-slate-200 text-slate-500'
          }`}
        >
          <Calendar className="w-5 h-5" />
        </div>
        <div className="w-px flex-1 bg-slate-200 mt-2" />
      </div>

      {/* Conteúdo */}
      <div className={`card flex-1 p-4 mb-0 ${isProximo ? 'ring-2 ring-primary-500 ring-offset-2' : ''}`}>
        {isProximo && (
          <span className="badge bg-primary-100 text-primary-700 mb-2">
            Próximo evento
          </span>
        )}
        {eHoje && (
          <span className="badge bg-gold-100 text-gold-700 mb-2">
            Hoje!
          </span>
        )}

        <h3 className="font-bold text-slate-800 text-base mb-2">{agenda.titulo}</h3>

        <div className="flex flex-wrap gap-3 text-sm text-slate-500 mb-3">
          <span className="flex items-center gap-1">
            <Calendar className="w-4 h-4 text-primary-500" />
            {format(dataEvento, "EEEE, d 'de' MMMM 'de' yyyy", { locale: ptBR })}
          </span>
          <span className="flex items-center gap-1">
            <Clock className="w-4 h-4 text-primary-500" />
            {format(dataEvento, 'HH:mm', { locale: ptBR })}
          </span>
          {agenda.local_evento && (
            <span className="flex items-center gap-1">
              <MapPin className="w-4 h-4 text-primary-500" />
              {agenda.local_evento}
            </span>
          )}
        </div>

        {agenda.descricao && (
          <p className="text-slate-600 text-sm">{agenda.descricao}</p>
        )}
      </div>
    </div>
  )
}
