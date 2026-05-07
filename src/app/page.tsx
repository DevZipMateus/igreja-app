import Link from 'next/link'
import { Church, BookOpen } from 'lucide-react'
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
        <div className="grid grid-cols-2 gap-3 sm:gap-4 sm:grid-cols-3 lg:grid-cols-4">
          {ministerios.map((m) => (
            <MinisterioCard key={m.id} ministerio={m} />
          ))}

          {/* Card especial PGMs (sempre presente) */}
          <Link
            href="/pgms"
            className="group block rounded-2xl overflow-hidden shadow-sm border border-slate-100 bg-white active:scale-[0.97] transition-transform"
          >
            <div className="relative aspect-square overflow-hidden bg-gradient-to-br from-primary-700 via-primary-800 to-primary-900 flex flex-col items-center justify-center p-3 text-white">
              <BookOpen className="w-10 h-10 mb-2 text-gold-300 group-hover:scale-110 transition-transform" />
              <p className="font-bold text-base sm:text-lg leading-tight text-center drop-shadow">
                PGMs
              </p>
              <p className="text-[10px] uppercase tracking-wide text-primary-200 mt-0.5">
                Pequenos Grupos
              </p>
              <span className="absolute top-2 right-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-gold-500/90 text-[10px] font-bold text-white">
                Membros
              </span>
            </div>
          </Link>

          {ministerios.length === 0 && (
            <div className="col-span-2 sm:col-span-3 lg:col-span-4 text-center py-12 text-slate-400">
              <Church className="w-14 h-14 mx-auto mb-3 opacity-30" />
              <p className="text-base font-medium">Nenhum ministério cadastrado ainda</p>
            </div>
          )}
        </div>
      </main>
    </div>
  )
}
