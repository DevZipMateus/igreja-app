import { Church } from 'lucide-react'
import { query } from '@/lib/db'
import { getSession } from '@/lib/auth'
import MinisterioCard from '@/components/MinisterioCard'
import BannerCarousel from '@/components/BannerCarousel'
import HomeHeader from '@/components/HomeHeader'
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
    <div className="min-h-screen flex flex-col bg-slate-50">
      <HomeHeader session={session} appName={appName} />

      <BannerCarousel banners={banners} />

      <main className="flex-1 px-4 py-5">
        {ministerios.length > 0 ? (
          <div className="grid grid-cols-2 gap-3 sm:gap-4 sm:grid-cols-3 lg:grid-cols-4">
            {ministerios.map((m) => (
              <MinisterioCard key={m.id} ministerio={m} />
            ))}
          </div>
        ) : (
          <div className="text-center py-16 text-slate-400">
            <Church className="w-14 h-14 mx-auto mb-4 opacity-30" />
            <p className="text-base font-medium">Nenhum ministério cadastrado ainda</p>
          </div>
        )}
      </main>
    </div>
  )
}
