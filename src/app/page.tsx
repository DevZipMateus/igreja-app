import Link from 'next/link'
import { Church, BookOpen, Info, Calendar } from 'lucide-react'
import { query } from '@/lib/db'
import { getSession } from '@/lib/auth'
import { getTema } from '@/lib/tema'
import MinisterioCard from '@/components/MinisterioCard'
import BannerCarousel from '@/components/BannerCarousel'
import HomeHeader from '@/components/HomeHeader'
import type { Ministerio, Banner } from '@/types'

export default async function HomePage() {
  const [session, ministerios, banners, tema] = await Promise.all([
    getSession(),
    query<Ministerio>('SELECT * FROM ministerios WHERE ativo = TRUE ORDER BY nome ASC').catch(
      () => [] as Ministerio[]
    ),
    query<Banner>(
      'SELECT * FROM banners WHERE ativo = TRUE ORDER BY ordem ASC, created_at DESC'
    ).catch(() => [] as Banner[]),
    getTema(),
  ])

  const appName = process.env.NEXT_PUBLIC_APP_NAME || 'Sistema Igreja'

  return (
    <div className="min-h-screen flex flex-col bg-app-bg">
      <HomeHeader
        session={session}
        appName={appName}
        logoUrl={tema.logo_url}
        nomeIgreja={tema.nome_igreja}
        exibirNome={tema.exibir_nome}
      />

      <BannerCarousel banners={banners} />

      <main className="flex-1 px-4 py-5">
        <div className="grid grid-cols-2 gap-3 sm:gap-4 sm:grid-cols-3 lg:grid-cols-4">
          {/* Cards especiais (sempre presentes) */}
          <Link
            href="/eventos"
            className="group block rounded-2xl overflow-hidden shadow-sm border border-app-border bg-app-card active:scale-[0.97] transition-transform"
          >
            <div 
              className={`relative aspect-square overflow-hidden bg-gradient-to-br from-amber-500 via-orange-500 to-rose-600 flex flex-col items-center justify-center p-3 text-white`}
              style={{ 
                backgroundColor: (tema.section_bg_color && tema.section_bg_color !== 'none') ? tema.section_bg_color : undefined,
                backgroundImage: (tema.section_bg_color && tema.section_bg_color !== 'none') ? 'none' : undefined,
                color: 'var(--app-section-text)' 
              }}
            >
              <Calendar className="w-10 h-10 mb-2 drop-shadow group-hover:scale-110 transition-transform" style={{ color: 'var(--app-section-text)' }} />
              <p className="font-bold text-base sm:text-lg leading-tight text-center drop-shadow">
                Eventos
              </p>
              <p className="text-[10px] uppercase tracking-wide opacity-90 mt-0.5">
                Próximos & destaques
              </p>
            </div>
          </Link>

          <Link
            href="/sobre"
            className="group block rounded-2xl overflow-hidden shadow-sm border border-app-border bg-app-card active:scale-[0.97] transition-transform"
          >
            <div 
              className={`relative aspect-square overflow-hidden bg-gradient-to-br from-emerald-600 via-teal-700 to-cyan-800 flex flex-col items-center justify-center p-3 text-white`}
              style={{ 
                backgroundColor: (tema.section_bg_color && tema.section_bg_color !== 'none') ? tema.section_bg_color : undefined,
                backgroundImage: (tema.section_bg_color && tema.section_bg_color !== 'none') ? 'none' : undefined,
                color: 'var(--app-section-text)' 
              }}
            >
              <Info className="w-10 h-10 mb-2 drop-shadow group-hover:scale-110 transition-transform" style={{ color: 'var(--app-section-text)' }} />
              <p className="font-bold text-base sm:text-lg leading-tight text-center drop-shadow">
                Sobre
              </p>
              <p className="text-[10px] uppercase tracking-wide opacity-90 mt-0.5">
                Conheça a igreja
              </p>
            </div>
          </Link>

          {ministerios.map((m) => (
            <MinisterioCard key={m.id} ministerio={m} />
          ))}

          <Link
            href="/pgms"
            className="group block rounded-2xl overflow-hidden shadow-sm border border-app-border bg-app-card active:scale-[0.97] transition-transform"
          >
            <div 
              className={`relative aspect-square overflow-hidden bg-gradient-to-br from-primary-700 via-primary-800 to-primary-900 flex flex-col items-center justify-center p-3 text-white`}
              style={{ 
                backgroundColor: (tema.section_bg_color && tema.section_bg_color !== 'none') ? tema.section_bg_color : undefined,
                backgroundImage: (tema.section_bg_color && tema.section_bg_color !== 'none') ? 'none' : undefined,
                color: 'var(--app-section-text)' 
              }}
            >
              <BookOpen className="w-10 h-10 mb-2 group-hover:scale-110 transition-transform" style={{ color: 'var(--app-accent)' }} />
              <p className="font-bold text-base sm:text-lg leading-tight text-center drop-shadow">
                PGMs
              </p>
              <p className="text-[10px] uppercase tracking-wide mt-0.5 opacity-90">
                Pequenos Grupos
              </p>
              <span className="absolute top-2 right-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-gold-500/90 text-[10px] font-bold text-white">
                Membros
              </span>
            </div>
          </Link>

          {ministerios.length === 0 && (
            <div className="col-span-2 sm:col-span-3 lg:col-span-4 text-center py-8 text-slate-400">
              <Church className="w-12 h-12 mx-auto mb-2 opacity-30" />
              <p className="text-sm">Os ministérios aparecerão aqui</p>
            </div>
          )}
        </div>
      </main>
    </div>
  )
}
