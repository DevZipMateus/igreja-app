'use client'

import { useState } from 'react'
import Image from 'next/image'
import { Calendar, Clock, MapPin, X, Tag, Shirt, Backpack, Info } from 'lucide-react'
import { format, isToday } from 'date-fns'
import { ptBR } from 'date-fns/locale'
import type { Agenda } from '@/types'

interface Props {
  agenda: Agenda
  isProximo?: boolean
}

function formatBRL(valor: number | string | null | undefined): string {
  if (valor === null || valor === undefined || valor === '') return ''
  const n = typeof valor === 'string' ? Number(valor) : valor
  if (isNaN(n)) return ''
  if (n === 0) return 'Gratuito'
  return n.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' })
}

export default function EventoCard({ agenda, isProximo = false }: Props) {
  const [open, setOpen] = useState(false)
  const data = new Date(agenda.data_evento)
  const eHoje = isToday(data)

  const valorFmt = formatBRL(agenda.valor)
  const extras = Array.isArray(agenda.extras) ? agenda.extras : []

  return (
    <>
      <button
        type="button"
        onClick={() => setOpen(true)}
        className={`group block w-full text-left rounded-2xl overflow-hidden bg-white border ${
          eHoje
            ? 'border-gold-300 ring-2 ring-gold-300'
            : isProximo
            ? 'border-primary-300 ring-2 ring-primary-200'
            : 'border-slate-100'
        } shadow-sm active:scale-[0.98] transition-transform`}
      >
        <div className="flex">
          <div
            className={`flex-shrink-0 w-20 sm:w-24 ${
              eHoje
                ? 'bg-gradient-to-b from-gold-500 to-gold-600'
                : 'bg-gradient-to-b from-primary-700 to-primary-900'
            } text-white flex flex-col items-center justify-center py-3`}
          >
            <span className="text-[10px] uppercase tracking-wide opacity-80">
              {format(data, 'MMM', { locale: ptBR }).replace('.', '')}
            </span>
            <span className="text-3xl font-bold leading-none">
              {format(data, 'dd', { locale: ptBR })}
            </span>
            <span className="text-[10px] mt-1 opacity-80">
              {format(data, 'EEE', { locale: ptBR })}
            </span>
          </div>

          <div className="flex-1 p-3 sm:p-4 min-w-0">
            <div className="flex items-start gap-2 mb-1">
              {eHoje && (
                <span className="badge bg-gold-100 text-gold-700 text-[10px]">Hoje</span>
              )}
              {isProximo && !eHoje && (
                <span className="badge bg-primary-100 text-primary-700 text-[10px]">
                  Próximo
                </span>
              )}
            </div>
            <h3 className="font-bold text-slate-800 text-sm sm:text-base leading-tight mb-1 line-clamp-2">
              {agenda.titulo}
            </h3>
            <div className="flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-slate-500">
              <span className="flex items-center gap-1">
                <Clock className="w-3.5 h-3.5" />
                {format(data, 'HH:mm', { locale: ptBR })}
              </span>
              {agenda.local_evento && (
                <span className="flex items-center gap-1 truncate max-w-[140px]">
                  <MapPin className="w-3.5 h-3.5 flex-shrink-0" />
                  <span className="truncate">{agenda.local_evento}</span>
                </span>
              )}
              {valorFmt && (
                <span className="flex items-center gap-1 font-medium text-emerald-700">
                  <Tag className="w-3.5 h-3.5" />
                  {valorFmt}
                </span>
              )}
            </div>
          </div>
        </div>
      </button>

      {open && (
        <div
          className="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-sm overflow-y-auto"
          onClick={() => setOpen(false)}
        >
          <div
            className="bg-white w-full sm:max-w-lg sm:rounded-2xl rounded-t-2xl shadow-2xl max-h-[92vh] overflow-y-auto safe-pb animate-slideUp"
            onClick={(e) => e.stopPropagation()}
          >
            {agenda.imagem_url && (
              <div className="relative w-full aspect-[16/9]">
                <Image
                  src={agenda.imagem_url}
                  alt={agenda.titulo}
                  fill
                  sizes="(max-width: 640px) 100vw, 512px"
                  className="object-cover"
                />
                <button
                  type="button"
                  onClick={() => setOpen(false)}
                  aria-label="Fechar"
                  className="absolute top-3 right-3 w-9 h-9 rounded-full bg-black/50 hover:bg-black/70 text-white flex items-center justify-center"
                >
                  <X className="w-5 h-5" />
                </button>
              </div>
            )}

            <div className="p-5 sm:p-6">
              {!agenda.imagem_url && (
                <button
                  type="button"
                  onClick={() => setOpen(false)}
                  aria-label="Fechar"
                  className="float-right -mr-2 -mt-2 w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center"
                >
                  <X className="w-5 h-5" />
                </button>
              )}

              <h2 className="text-xl sm:text-2xl font-bold text-slate-800 leading-tight mb-3 pr-8">
                {agenda.titulo}
              </h2>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 mb-4">
                <div className="flex items-start gap-2 bg-primary-50 text-primary-800 rounded-lg px-3 py-2">
                  <Calendar className="w-4 h-4 mt-0.5 flex-shrink-0" />
                  <div className="text-sm">
                    <p className="font-semibold capitalize">
                      {format(data, "EEEE, dd 'de' MMMM", { locale: ptBR })}
                    </p>
                    <p className="text-xs opacity-80">{format(data, 'yyyy', { locale: ptBR })}</p>
                  </div>
                </div>
                <div className="flex items-start gap-2 bg-primary-50 text-primary-800 rounded-lg px-3 py-2">
                  <Clock className="w-4 h-4 mt-0.5 flex-shrink-0" />
                  <div className="text-sm">
                    <p className="font-semibold">{format(data, 'HH:mm')}</p>
                    <p className="text-xs opacity-80">Horário</p>
                  </div>
                </div>
              </div>

              <dl className="space-y-3">
                {agenda.local_evento && (
                  <DetalheLinha icon={<MapPin className="w-4 h-4" />} label="Local">
                    {agenda.local_evento}
                  </DetalheLinha>
                )}
                {valorFmt && (
                  <DetalheLinha icon={<Tag className="w-4 h-4" />} label="Valor">
                    <span className={agenda.valor === 0 ? 'text-emerald-700 font-semibold' : ''}>
                      {valorFmt}
                    </span>
                  </DetalheLinha>
                )}
                {agenda.vestimenta && (
                  <DetalheLinha icon={<Shirt className="w-4 h-4" />} label="Vestimenta">
                    {agenda.vestimenta}
                  </DetalheLinha>
                )}
                {agenda.o_que_levar && (
                  <DetalheLinha icon={<Backpack className="w-4 h-4" />} label="O que levar">
                    {agenda.o_que_levar}
                  </DetalheLinha>
                )}
                {extras.map((e, i) =>
                  e.label || e.valor ? (
                    <DetalheLinha
                      key={i}
                      icon={<Info className="w-4 h-4" />}
                      label={e.label || 'Informação'}
                    >
                      {e.valor}
                    </DetalheLinha>
                  ) : null
                )}
              </dl>

              {agenda.descricao && (
                <div className="mt-5 pt-5 border-t border-slate-100">
                  <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">
                    Descrição
                  </h3>
                  <p className="text-slate-700 text-sm whitespace-pre-line leading-relaxed">
                    {agenda.descricao}
                  </p>
                </div>
              )}

              {agenda.link_inscricao ? (
                <div className="mt-6 flex flex-col gap-2">
                  <a
                    href={agenda.link_inscricao}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="btn-primary w-full text-center"
                  >
                    Fazer Inscrição
                  </a>
                  <button
                    type="button"
                    onClick={() => setOpen(false)}
                    className="btn-secondary w-full"
                  >
                    Fechar
                  </button>
                </div>
              ) : (
                <button
                  type="button"
                  onClick={() => setOpen(false)}
                  className="btn-primary w-full mt-6"
                >
                  Fechar
                </button>
              )}
            </div>
          </div>
        </div>
      )}
    </>
  )
}

function DetalheLinha({
  icon,
  label,
  children,
}: {
  icon: React.ReactNode
  label: string
  children: React.ReactNode
}) {
  return (
    <div className="flex items-start gap-3">
      <div className="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center flex-shrink-0">
        {icon}
      </div>
      <div className="flex-1 min-w-0">
        <dt className="text-xs uppercase tracking-wide text-slate-400 font-medium">{label}</dt>
        <dd className="text-sm text-slate-800 mt-0.5 whitespace-pre-line">{children}</dd>
      </div>
    </div>
  )
}
