'use client'

import { useState } from 'react'
import Image from 'next/image'
import {
  Calendar,
  Clock,
  MapPin,
  X,
  Tag,
  Shirt,
  Backpack,
  ExternalLink,
  CalendarPlus,
} from 'lucide-react'
import { format, isToday, isFuture } from 'date-fns'
import { ptBR } from 'date-fns/locale'
import type { Banner } from '@/types'

interface Props {
  banner: Banner
}

function formatBRL(valor: number | string | null | undefined): string {
  if (valor === null || valor === undefined || valor === '') return ''
  const n = typeof valor === 'string' ? Number(valor) : valor
  if (isNaN(n)) return ''
  if (n === 0) return 'Gratuito'
  return n.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' })
}

export default function EventoBannerCard({ banner }: Props) {
  const [open, setOpen] = useState(false)
  const dt = banner.data_evento ? new Date(banner.data_evento) : null
  const eHoje = dt ? isToday(dt) : false
  const eFuturo = dt ? isFuture(dt) : false
  const valorFmt = formatBRL(banner.valor)

  return (
    <>
      <button
        type="button"
        onClick={() => setOpen(true)}
        className="group block w-full text-left rounded-2xl overflow-hidden bg-white border border-slate-100 shadow-sm active:scale-[0.98] transition-transform"
      >
        <div className="relative aspect-video overflow-hidden bg-slate-100">
          <Image
            src={banner.imagem_url}
            alt={banner.titulo}
            fill
            sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw"
            className="object-cover group-hover:scale-105 transition-transform duration-500"
          />
          <div className="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent" />
          {dt && (
            <div className="absolute top-2 left-2">
              <span
                className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide ${
                  eHoje
                    ? 'bg-gold-500 text-white'
                    : eFuturo
                    ? 'bg-white/90 text-primary-800'
                    : 'bg-slate-700/80 text-white'
                }`}
              >
                <Calendar className="w-3 h-3" />
                {eHoje
                  ? 'Hoje'
                  : eFuturo
                  ? format(dt, "dd 'de' MMM", { locale: ptBR })
                  : 'Encerrado'}
              </span>
            </div>
          )}
          <div className="absolute inset-x-0 bottom-0 p-3 sm:p-4">
            <h3 className="text-white font-bold text-base sm:text-lg leading-tight drop-shadow line-clamp-2">
              {banner.titulo}
            </h3>
            {dt && (
              <p className="text-white/85 text-xs sm:text-sm mt-1 flex items-center gap-1">
                <Clock className="w-3.5 h-3.5" />
                {format(dt, "EEE, dd/MM 'às' HH:mm", { locale: ptBR })}
              </p>
            )}
          </div>
        </div>
      </button>

      {open && (
        <div
          className="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/70 backdrop-blur-sm overflow-y-auto"
          onClick={() => setOpen(false)}
        >
          <div
            className="bg-white w-full sm:max-w-lg sm:rounded-2xl rounded-t-2xl shadow-2xl max-h-[92vh] overflow-y-auto safe-pb animate-slideUp"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="relative w-full aspect-video">
              <Image
                src={banner.imagem_url}
                alt={banner.titulo}
                fill
                sizes="(max-width: 640px) 100vw, 512px"
                className="object-cover"
              />
              <button
                type="button"
                onClick={() => setOpen(false)}
                aria-label="Fechar"
                className="absolute top-3 right-3 w-9 h-9 rounded-full bg-black/55 hover:bg-black/75 text-white flex items-center justify-center"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="p-5 sm:p-6">
              <h2 className="text-xl sm:text-2xl font-bold text-slate-800 leading-tight mb-3">
                {banner.titulo}
              </h2>

              {dt && (
                <div className="grid grid-cols-2 gap-2 mb-4">
                  <div className="flex items-start gap-2 bg-primary-50 text-primary-800 rounded-lg px-3 py-2">
                    <Calendar className="w-4 h-4 mt-0.5 flex-shrink-0" />
                    <div className="text-sm">
                      <p className="font-semibold capitalize leading-tight">
                        {format(dt, "EEEE, dd 'de' MMMM", { locale: ptBR })}
                      </p>
                      <p className="text-xs opacity-80">{format(dt, 'yyyy')}</p>
                    </div>
                  </div>
                  <div className="flex items-start gap-2 bg-primary-50 text-primary-800 rounded-lg px-3 py-2">
                    <Clock className="w-4 h-4 mt-0.5 flex-shrink-0" />
                    <div className="text-sm">
                      <p className="font-semibold">{format(dt, 'HH:mm')}</p>
                      <p className="text-xs opacity-80">Horário</p>
                    </div>
                  </div>
                </div>
              )}

              <dl className="space-y-3">
                {banner.local_evento && (
                  <Linha icon={<MapPin className="w-4 h-4" />} label="Local">
                    {banner.local_evento}
                  </Linha>
                )}
                {valorFmt && (
                  <Linha icon={<Tag className="w-4 h-4" />} label="Valor">
                    <span className={Number(banner.valor) === 0 ? 'text-emerald-700 font-semibold' : ''}>
                      {valorFmt}
                    </span>
                  </Linha>
                )}
                {banner.vestimenta && (
                  <Linha icon={<Shirt className="w-4 h-4" />} label="Vestimenta">
                    {banner.vestimenta}
                  </Linha>
                )}
                {banner.o_que_levar && (
                  <Linha icon={<Backpack className="w-4 h-4" />} label="O que levar">
                    {banner.o_que_levar}
                  </Linha>
                )}
              </dl>

              {banner.descricao && (
                <div className="mt-5 pt-5 border-t border-slate-100">
                  <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">
                    Sobre o evento
                  </h3>
                  <p className="text-slate-700 text-sm whitespace-pre-line leading-relaxed">
                    {banner.descricao}
                  </p>
                </div>
              )}

              {banner.link_inscricao && (
                <a
                  href={banner.link_inscricao}
                  target="_blank"
                  rel="noopener"
                  className="btn-primary w-full mt-6 bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 border-emerald-600"
                >
                  <CalendarPlus className="w-5 h-5" />
                  Inscrever-se
                  <ExternalLink className="w-4 h-4" />
                </a>
              )}

              <button
                type="button"
                onClick={() => setOpen(false)}
                className={`btn-secondary w-full ${banner.link_inscricao ? 'mt-2' : 'mt-6'}`}
              >
                Fechar
              </button>
            </div>
          </div>
        </div>
      )}
    </>
  )
}

function Linha({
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
