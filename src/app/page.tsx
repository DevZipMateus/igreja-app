import { Church } from 'lucide-react'
import { query } from '@/lib/db'
import { getSession } from '@/lib/auth'
import MinisterioCard from '@/components/MinisterioCard'
import BannerCarousel from '@/components/BannerCarousel'
import Navbar from '@/components/Navbar'
import type { Ministerio, Banner } from '@/types'

export default async function HomePage() {
  const [session, ministerios, banners] = await Promise.all([
    getSession(),
    query<Ministerio>('SELECT * FROM ministerios WHERE ativo = TRUE ORDER BY nome ASC').catch(
      () => [] as Ministerio[]
    ),
    query<Banner>(
      'SELECT * FROM banners WHERE ativo = TRUE ORDER BY ordem ASC, created_at DESC'
    ).catch(() => [] as Banner[]),
  ])

  const appName = process.env.NEXT_PUBLIC_APP_NAME || 'Sistema Igreja'

  return (
    <div className="min-h-screen flex flex-col">
      <Navbar session={session} />

      {/* Carrossel de banners de eventos */}
      <BannerCarousel banners={banners} />

      {/* Ministérios */}
      <main className="flex-1 py-12 px-4">
        <div className="max-w-6xl mx-auto">
          <div className="mb-8 text-center">
            <h2 className="section-title">Nossos Ministérios</h2>
            <p className="text-slate-500">Conheça os ministérios e confira a agenda de cada um</p>
          </div>

          {ministerios.length > 0 ? (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
              {ministerios.map((m) => (
                <MinisterioCard key={m.id} ministerio={m} />
              ))}
            </div>
          ) : (
            <div className="text-center py-16 text-slate-400">
              <Church className="w-16 h-16 mx-auto mb-4 opacity-30" />
              <p className="text-lg font-medium">Nenhum ministério cadastrado ainda</p>
              <p className="text-sm mt-1">Volte em breve!</p>
            </div>
          )}
        </div>
      </main>

      {/* Footer */}
      <footer className="bg-white border-t border-slate-100 py-6 px-4 text-center text-sm text-slate-400">
        <p>&copy; {new Date().getFullYear()} {appName}. Todos os direitos reservados.</p>
      </footer>
    </div>
  )
}
