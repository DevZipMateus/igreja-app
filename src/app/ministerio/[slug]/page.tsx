import { notFound } from 'next/navigation'
import Link from 'next/link'
import Image from 'next/image'
import { ChevronLeft, CalendarX, Clock, MapPin, Calendar } from 'lucide-react'
import { queryOne, query } from '@/lib/db'
import EventoCard from '@/components/EventoCard'
import { getSession } from '@/lib/auth'
import type { Ministerio, Agenda, HorarioMinisterio } from '@/types'

interface PageProps {
  params: { slug: string }
}

export async function generateMetadata({ params }: PageProps) {
  const ministerio = await queryOne<Ministerio>(
    'SELECT nome, descricao FROM ministerios WHERE slug = $1 AND ativo = TRUE',
    [params.slug]
  ).catch(() => null)

  if (!ministerio) return { title: 'Ministério não encontrado' }

  return {
    title: ministerio.nome,
    description: ministerio.descricao,
  }
}

export default async function MinisterioPage({ params }: PageProps) {
  const ministerio = await queryOne<Ministerio>(
    'SELECT * FROM ministerios WHERE slug = $1 AND ativo = TRUE',
    [params.slug]
  ).catch(() => null)

  if (!ministerio) notFound()

  // (sessão buscada para uso futuro / validação de acessos)
  await getSession().catch(() => null)

  const [agendas, horarios] = await Promise.all([
    query<Agenda>(
      `SELECT * FROM agendas
       WHERE ministerio_id = $1 AND data_evento >= NOW()
       ORDER BY data_evento ASC`,
      [ministerio.id]
    ).catch(() => [] as Agenda[]),
    query<HorarioMinisterio>(
      `SELECT * FROM horarios_ministerios
       WHERE ministerio_id = $1 AND ativo = TRUE
       ORDER BY
         CASE dia_semana
           WHEN 'Segunda' THEN 1 WHEN 'Terça' THEN 2 WHEN 'Quarta' THEN 3
           WHEN 'Quinta'  THEN 4 WHEN 'Sexta' THEN 5 WHEN 'Sábado' THEN 6
           WHEN 'Domingo' THEN 7 ELSE 8 END,
         horario ASC`,
      [ministerio.id]
    ).catch(() => [] as HorarioMinisterio[]),
  ])

  return (
    <div className="min-h-screen flex flex-col bg-slate-50">
      {/* Header com capa */}
      <div className="relative h-48 sm:h-64 bg-primary-800 overflow-hidden safe-pt">
        {ministerio.imagem_capa ? (
          <Image
            src={ministerio.imagem_capa}
            alt={ministerio.nome}
            fill
            sizes="100vw"
            className="object-cover"
            priority
          />
        ) : null}
        <div className="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-black/30" />

        <div className="absolute top-0 left-0 right-0 px-3 pt-3 safe-pt">
          <Link
            href="/"
            className="inline-flex items-center justify-center w-10 h-10 rounded-full bg-white/20 backdrop-blur-sm text-white hover:bg-white/30 active:scale-95 transition"
            aria-label="Voltar"
          >
            <ChevronLeft className="w-5 h-5" />
          </Link>
        </div>

        <div className="absolute bottom-0 left-0 right-0 p-4 sm:p-5">
          <h1 className="text-xl sm:text-3xl font-bold text-white drop-shadow-lg leading-tight">
            {ministerio.nome}
          </h1>
          {ministerio.descricao && (
            <p className="text-white/80 text-xs sm:text-sm mt-1 line-clamp-2 max-w-2xl">
              {ministerio.descricao}
            </p>
          )}
        </div>
      </div>

      <main className="flex-1 px-4 py-5 space-y-7 max-w-2xl w-full mx-auto">
        {/* Horários fixos */}
        <section>
          <div className="flex items-center gap-2 mb-3">
            <Clock className="w-5 h-5 text-primary-700" />
            <h2 className="font-bold text-slate-800 text-lg">Horários fixos</h2>
          </div>

          {horarios.length > 0 ? (
            <ul className="space-y-2">
              {horarios.map((h) => (
                <li
                  key={h.id}
                  className="bg-white rounded-2xl border border-slate-100 shadow-sm p-3 sm:p-4 flex items-center gap-3"
                >
                  <div className="flex-shrink-0 w-14 h-14 rounded-xl bg-gradient-to-br from-primary-700 to-primary-900 text-white flex flex-col items-center justify-center">
                    <span className="text-[10px] uppercase tracking-wide opacity-80">
                      {h.dia_semana.slice(0, 3)}
                    </span>
                    <span className="text-sm font-bold">{h.horario.slice(0, 5)}</span>
                  </div>
                  <div className="flex-1 min-w-0">
                    <p className="font-semibold text-slate-800 text-sm sm:text-base leading-tight">
                      {h.titulo}
                    </p>
                    <div className="flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-slate-500 mt-0.5">
                      <span className="flex items-center gap-1">
                        <Clock className="w-3 h-3" />
                        Toda {h.dia_semana.toLowerCase()}, {h.horario.slice(0, 5)}
                      </span>
                      {h.local_evento && (
                        <span className="flex items-center gap-1 truncate max-w-[180px]">
                          <MapPin className="w-3 h-3 flex-shrink-0" />
                          <span className="truncate">{h.local_evento}</span>
                        </span>
                      )}
                    </div>
                    {h.observacao && (
                      <p className="text-xs text-slate-500 mt-1 line-clamp-2">{h.observacao}</p>
                    )}
                  </div>
                </li>
              ))}
            </ul>
          ) : (
            <div className="bg-white rounded-2xl border border-dashed border-slate-200 p-6 text-center text-slate-400">
              <Clock className="w-8 h-8 mx-auto mb-2 opacity-40" />
              <p className="text-sm">Nenhum horário fixo cadastrado</p>
            </div>
          )}
        </section>

        {/* Eventos */}
        <section>
          <div className="flex items-center gap-2 mb-3">
            <Calendar className="w-5 h-5 text-primary-700" />
            <h2 className="font-bold text-slate-800 text-lg">Próximos eventos</h2>
          </div>

          {agendas.length > 0 ? (
            <ul className="space-y-3">
              {agendas.map((a, idx) => (
                <li key={a.id}>
                  <EventoCard agenda={a} isProximo={idx === 0} />
                </li>
              ))}
            </ul>
          ) : (
            <div className="bg-white rounded-2xl border border-dashed border-slate-200 p-6 text-center text-slate-400">
              <CalendarX className="w-8 h-8 mx-auto mb-2 opacity-40" />
              <p className="text-sm">Nenhum evento agendado</p>
              <p className="text-xs mt-0.5">Novidades em breve!</p>
            </div>
          )}
        </section>
      </main>
    </div>
  )
}
