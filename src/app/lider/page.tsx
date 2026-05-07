import { redirect } from 'next/navigation'
import { getSession } from '@/lib/auth'
import { query } from '@/lib/db'
import { isLider } from '@/lib/auth'
import type { Ministerio, Agenda } from '@/types'
import LiderMinisterioSection from './LiderMinisterioSection'
import HomeHeader from '@/components/HomeHeader'

export const metadata = {
  title: 'Área do Líder',
}

interface MinisterioComAgendas extends Ministerio {
  agendas: Agenda[]
}

export default async function LiderPage() {
  const session = await getSession()
  if (!session || !isLider(session.role)) redirect('/login')

  // Buscar ministérios que o líder gerencia
  let ministerioIds: string[] = []

  if (session.role === 'admin_master') {
    // Admin vê todos os ministérios
    const todos = await query<{ id: string }>(
      'SELECT id FROM ministerios WHERE ativo = TRUE ORDER BY nome ASC'
    ).catch(() => [])
    ministerioIds = todos.map((m) => m.id)
  } else {
    const liderMins = await query<{ ministerio_id: string }>(
      'SELECT ministerio_id FROM lideres_ministerios WHERE user_id = $1',
      [session.sub]
    ).catch(() => [])
    ministerioIds = liderMins.map((lm) => lm.ministerio_id)
  }

  // Buscar ministérios com suas agendas futuras
  const ministeriosComAgendas: MinisterioComAgendas[] = []

  for (const minId of ministerioIds) {
    const ministerio = await query<Ministerio>(
      'SELECT * FROM ministerios WHERE id = $1',
      [minId]
    ).then((rows) => rows[0]).catch(() => null)

    if (!ministerio) continue

    const agendas = await query<Agenda>(
      `SELECT * FROM agendas WHERE ministerio_id = $1 ORDER BY data_evento ASC`,
      [minId]
    ).catch(() => [] as Agenda[])

    ministeriosComAgendas.push({ ...ministerio, agendas })
  }

  const appName = process.env.NEXT_PUBLIC_APP_NAME || 'Sistema Igreja'

  return (
    <div className="min-h-screen flex flex-col bg-slate-50">
      <HomeHeader session={session} appName={appName} />

      <div className="bg-gradient-to-br from-primary-800 to-primary-900 text-white px-4 py-5 sm:py-8">
        <div className="max-w-4xl mx-auto">
          <h1 className="text-xl sm:text-2xl font-bold mb-1">Área do Líder</h1>
          <p className="text-primary-200 text-xs sm:text-sm">
            Olá {session.nome}, gerencie a agenda dos seus ministérios.
          </p>
        </div>
      </div>

      <main className="flex-1 px-4 py-5 sm:py-8">
        <div className="max-w-4xl mx-auto space-y-5 sm:space-y-8">
          {ministeriosComAgendas.length === 0 ? (
            <div className="text-center py-10 px-4 text-slate-400 bg-white rounded-2xl border border-dashed border-slate-200">
              <p className="font-medium text-sm">Você ainda não gerencia ministérios.</p>
              <p className="text-xs mt-1">Solicite ao administrador a atribuição.</p>
            </div>
          ) : (
            ministeriosComAgendas.map((m) => (
              <LiderMinisterioSection key={m.id} ministerio={m} agendas={m.agendas} />
            ))
          )}
        </div>
      </main>
    </div>
  )
}
