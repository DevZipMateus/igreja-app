import { redirect } from 'next/navigation'
import { Lock, Users } from 'lucide-react'
import { getSession } from '@/lib/auth'
import { query } from '@/lib/db'
import PGMCard from '@/components/PGMCard'
import Navbar from '@/components/Navbar'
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

  return (
    <div className="min-h-screen flex flex-col">
      <Navbar session={session} />

      {/* Header */}
      <div className="bg-gradient-to-br from-primary-800 to-primary-900 text-white py-10 px-4">
        <div className="max-w-4xl mx-auto flex items-center gap-4">
          <div className="w-12 h-12 bg-white/10 rounded-xl flex items-center justify-center">
            <Lock className="w-6 h-6 text-gold-400" />
          </div>
          <div>
            <h1 className="text-2xl font-bold">PGMs</h1>
            <p className="text-primary-200 text-sm">Área exclusiva para membros</p>
          </div>
        </div>
      </div>

      <main className="flex-1 py-8 px-4">
        <div className="max-w-4xl mx-auto">
          <div className="flex items-center gap-2 mb-6">
            <Users className="w-5 h-5 text-primary-600" />
            <h2 className="section-title mb-0">Pequenos Grupos de Membros</h2>
          </div>
          <p className="text-slate-500 mb-8 text-sm">
            Encontre um PGM perto de você e faça parte da comunidade!
          </p>

          {pgms.length > 0 ? (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
              {pgms.map((pgm) => (
                <PGMCard key={pgm.id} pgm={pgm} />
              ))}
            </div>
          ) : (
            <div className="text-center py-12 text-slate-400">
              <Users className="w-12 h-12 mx-auto mb-3 opacity-40" />
              <p className="font-medium">Nenhum PGM cadastrado</p>
              <p className="text-sm mt-1">Em breve haverá grupos disponíveis.</p>
            </div>
          )}
        </div>
      </main>
    </div>
  )
}
