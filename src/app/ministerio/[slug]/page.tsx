import { notFound } from 'next/navigation'
import Link from 'next/link'
import Image from 'next/image'
import { ChevronLeft, CalendarX } from 'lucide-react'
import { queryOne, query } from '@/lib/db'
import AgendaItem from '@/components/AgendaItem'
import Navbar from '@/components/Navbar'
import { getSession } from '@/lib/auth'
import type { Ministerio, Agenda } from '@/types'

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
  const [ministerio, session] = await Promise.all([
    queryOne<Ministerio>(
      'SELECT * FROM ministerios WHERE slug = $1 AND ativo = TRUE',
      [params.slug]
    ).catch(() => null),
    getSession(),
  ])

  if (!ministerio) notFound()

  const agendas = await query<Agenda>(
    `SELECT * FROM agendas
     WHERE ministerio_id = $1 AND data_evento >= NOW()
     ORDER BY data_evento ASC`,
    [ministerio.id]
  ).catch(() => [] as Agenda[])

  return (
    <div className="min-h-screen flex flex-col">
      <Navbar session={session} />

      {/* Header do ministério */}
      <div className="relative h-48 sm:h-64 bg-primary-800 overflow-hidden">
        {ministerio.imagem_capa ? (
          <Image
            src={ministerio.imagem_capa}
            alt={ministerio.nome}
            fill
            className="object-cover"
            priority
          />
        ) : null}
        <div className="absolute inset-0 bg-gradient-to-t from-black/70 via-black/30 to-transparent" />

        <div className="absolute bottom-0 left-0 right-0 p-6">
          <Link
            href="/"
            className="inline-flex items-center gap-1 text-white/80 hover:text-white text-sm mb-3 transition-colors"
          >
            <ChevronLeft className="w-4 h-4" />
            Voltar
          </Link>
          <h1 className="text-2xl sm:text-3xl font-bold text-white">{ministerio.nome}</h1>
        </div>
      </div>

      {/* Conteúdo */}
      <main className="flex-1 py-8 px-4">
        <div className="max-w-2xl mx-auto">
          {ministerio.descricao && (
            <p className="text-slate-600 mb-8 leading-relaxed">{ministerio.descricao}</p>
          )}

          <h2 className="section-title mb-6">Próximos Eventos</h2>

          {agendas.length > 0 ? (
            <div>
              {agendas.map((agenda, idx) => (
                <AgendaItem key={agenda.id} agenda={agenda} isFirst={idx === 0} />
              ))}
            </div>
          ) : (
            <div className="text-center py-12 text-slate-400">
              <CalendarX className="w-12 h-12 mx-auto mb-3 opacity-40" />
              <p className="font-medium">Nenhum evento agendado</p>
              <p className="text-sm mt-1">Novidades em breve!</p>
            </div>
          )}
        </div>
      </main>
    </div>
  )
}
