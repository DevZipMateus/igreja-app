import { redirect } from 'next/navigation'
import Link from 'next/link'
import { ChevronLeft, Lock, Users } from 'lucide-react'
import { getSession } from '@/lib/auth'
import { query } from '@/lib/db'
import PGMCard from '@/components/PGMCard'
import HomeHeader from '@/components/HomeHeader'
import type { PGM } from '@/types'

export const metadata = {
  title: 'PGMs - Pequenos Grupos',
}

export default async function PGMsPage() {
  const session = await getSession()
  if (!session) redirect('/login')

  const pgms = await query<PGM>(
    `SELECT id, nome_grupo, lider_pgm, endereco, link_maps, dia_semana,
            TO_CHAR(horario, 'HH24:MI') AS horario, ativo
     FROM pgms
     WHERE ativo = TRUE
     ORDER BY dia_semana, horario ASC`
  ).catch(() => [] as PGM[])

  const appName = process.env.NEXT_PUBLIC_APP_NAME || 'Sistema Igreja'

  return (
    <div className="min-h-screen flex flex-col bg-slate-50">
      <HomeHeader session={session} appName={appName} />

      <div className="bg-gradient-to-br from-primary-800 to-primary-900 text-white px-4 py-6 sm:py-10">
        <div className="max-w-4xl mx-auto">
          <Link
            href="/"
            className="inline-flex items-center gap-1 text-primary-200 hover:text-white text-xs sm:text-sm mb-3"
          >
            <ChevronLeft className="w-4 h-4" /> Voltar
          </Link>
          <div className="flex items-center gap-3">
            <div className="w-11 h-11 sm:w-12 sm:h-12 bg-white/10 rounded-xl flex items-center justify-center flex-shrink-0">
              <Lock className="w-5 h-5 sm:w-6 sm:h-6 text-gold-400" />
            </div>
            <div className="min-w-0">
              <h1 className="text-xl sm:text-2xl font-bold leading-tight">PGMs</h1>
              <p className="text-primary-200 text-xs sm:text-sm">Área exclusiva para membros</p>
            </div>
          </div>
        </div>
      </div>

      <main className="flex-1 px-4 py-5 sm:py-8">
        <div className="max-w-4xl mx-auto">
          <div className="flex items-center gap-2 mb-2">
            <Users className="w-5 h-5 text-primary-600" />
            <h2 className="font-bold text-slate-800 text-base sm:text-lg">
              Pequenos Grupos de Membros
            </h2>
          </div>
          <p className="text-slate-500 mb-5 text-xs sm:text-sm">
            Encontre um PGM perto de você e faça parte da comunidade.
          </p>

          {pgms.length > 0 ? (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
              {pgms.map((pgm) => (
                <PGMCard key={pgm.id} pgm={pgm} />
              ))}
            </div>
          ) : (
            <div className="text-center py-12 text-slate-400 bg-white rounded-2xl border border-dashed border-slate-200">
              <Users className="w-10 h-10 mx-auto mb-2 opacity-40" />
              <p className="font-medium text-sm">Nenhum PGM cadastrado</p>
              <p className="text-xs mt-1">Em breve haverá grupos disponíveis.</p>
            </div>
          )}
        </div>
      </main>
    </div>
  )
}
