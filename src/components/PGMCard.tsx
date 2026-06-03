import { MapPin, User, Clock, ExternalLink } from 'lucide-react'
import type { PGM } from '@/types'

interface PGMCardProps {
  pgm: PGM
}

const diasSemana: Record<string, string> = {
  'Segunda-feira': 'Seg',
  'Terça-feira': 'Ter',
  'Quarta-feira': 'Qua',
  'Quinta-feira': 'Qui',
  'Sexta-feira': 'Sex',
  'Sábado': 'Sáb',
  'Domingo': 'Dom',
}

export default function PGMCard({ pgm }: PGMCardProps) {
  const diaAbrev = diasSemana[pgm.dia_semana] || pgm.dia_semana

  return (
    <div className="card p-5 hover:shadow-md transition-shadow">
      {/* Header */}
      <div className="flex items-start justify-between gap-3 mb-4">
        <div>
          <h3 className="font-bold text-slate-800 text-base">{pgm.nome_grupo}</h3>
          <div className="flex items-center gap-1 text-slate-500 text-sm mt-1">
            <User className="w-4 h-4" />
            <span>{pgm.lider_pgm}</span>
          </div>
        </div>
        <div className="flex flex-col items-center bg-primary-50 text-primary-700 rounded-xl px-3 py-2 min-w-[56px] text-center">
          <span className="text-xs font-semibold uppercase">{diaAbrev}</span>
          <span className="text-sm font-bold">{pgm.horario}</span>
        </div>
      </div>

      {/* Endereço */}
      <div className="flex items-start gap-2 text-sm text-slate-600 mb-3">
        <MapPin className="w-4 h-4 text-primary-500 mt-0.5 flex-shrink-0" />
        <span>{pgm.endereco}</span>
      </div>

      {/* Dia e horário completo */}
      <div className="flex items-center gap-2 text-sm text-slate-500 mb-4">
        <Clock className="w-4 h-4 text-primary-500" />
        <span>{pgm.dia_semana} às {pgm.horario}</span>
      </div>

      {/* Link Maps */}
      {pgm.link_maps && (
        <a
          href={pgm.link_maps}
          target="_blank"
          rel="noopener noreferrer"
          className="btn-secondary text-sm w-full"
        >
          <ExternalLink className="w-4 h-4" />
          Ver no Maps
        </a>
      )}
    </div>
  )
}
