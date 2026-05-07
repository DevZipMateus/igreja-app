import Link from 'next/link'
import { CalendarX, ChevronLeft, Calendar } from 'lucide-react'
import { query } from '@/lib/db'
import { getSession } from '@/lib/auth'
import HomeHeader from '@/components/HomeHeader'
import EventoBannerCard from '@/components/EventoBannerCard'
import type { Banner } from '@/types'

export const metadata = {
  title: 'Eventos',
}

export default async function EventosPage() {
  const [banners, session] = await Promise.all([
    query<Banner>(
      `SELECT * FROM banners
       WHERE ativo = TRUE
       ORDER BY
         CASE
           WHEN data_evento IS NULL THEN 1
           WHEN data_evento >= NOW() THEN 0
           ELSE 2
         END,
         data_evento ASC NULLS LAST,
         ordem ASC,
         created_at DESC`
    ).catch(() => [] as Banner[]),
    getSession(),
  ])

  const futuros = banners.filter(
    (b) => !b.data_evento || new Date(b.data_evento) >= new Date()
  )
  const passados = banners.filter(
    (b) => b.data_evento && new Date(b.data_evento) < new Date()
  )

  const appName = process.env.NEXT_PUBLIC_APP_NAME || 'Sistema Igreja'

  return (
    <div className="min-h-screen flex flex-col bg-slate-50">
      <HomeHeader session={session} appName={appName} />

      <div className="bg-gradient-to-br from-primary-800 to-primary-900 text-white px-4 py-5 sm:py-8">
        <div className="max-w-4xl mx-auto">
          <Link
            href="/"
            className="inline-flex items-center gap-1 text-primary-200 hover:text-white text-xs sm:text-sm mb-3"
          >
            <ChevronLeft className="w-4 h-4" /> Voltar
          </Link>
          <div className="flex items-center gap-3">
            <div className="w-11 h-11 sm:w-12 sm:h-12 bg-white/10 rounded-xl flex items-center justify-center flex-shrink-0">
              <Calendar className="w-5 h-5 sm:w-6 sm:h-6 text-gold-300" />
            </div>
            <div className="min-w-0">
              <h1 className="text-xl sm:text-2xl font-bold leading-tight">Eventos</h1>
              <p className="text-primary-200 text-xs sm:text-sm">
                Agenda e destaques da igreja
              </p>
            </div>
          </div>
        </div>
      </div>

      <main className="flex-1 px-4 py-5 sm:py-8">
        <div className="max-w-4xl mx-auto space-y-7">
          {banners.length === 0 ? (
            <div className="bg-white rounded-2xl border border-dashed border-slate-200 p-10 text-center text-slate-400">
              <CalendarX className="w-12 h-12 mx-auto mb-3 opacity-40" />
              <p className="font-semibold text-base">Nenhum evento publicado</p>
              <p className="text-xs mt-1">
                Os eventos cadastrados pelo administrador aparecerão aqui.
              </p>
            </div>
          ) : (
            <>
              {futuros.length > 0 && (
                <section>
                  <h2 className="text-xs uppercase tracking-wide text-slate-500 font-semibold mb-3">
                    Em destaque
                  </h2>
                  <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                    {futuros.map((b) => (
                      <EventoBannerCard key={b.id} banner={b} />
                    ))}
                  </div>
                </section>
              )}

              {passados.length > 0 && (
                <section>
                  <h2 className="text-xs uppercase tracking-wide text-slate-500 font-semibold mb-3">
                    Eventos anteriores
                  </h2>
                  <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 opacity-80">
                    {passados.map((b) => (
                      <EventoBannerCard key={b.id} banner={b} />
                    ))}
                  </div>
                </section>
              )}
            </>
          )}
        </div>
      </main>
    </div>
  )
}
