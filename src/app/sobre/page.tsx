import Link from 'next/link'
import Image from 'next/image'
import {
  ChevronLeft,
  Target,
  Eye,
  Heart,
  Clock,
  MapPin,
  Phone,
  Mail,
  Instagram,
  Facebook,
  Youtube,
} from 'lucide-react'
import { queryOne } from '@/lib/db'
import { getSession } from '@/lib/auth'
import HomeHeader from '@/components/HomeHeader'
import SobreGaleriaCarousel from '@/components/SobreGaleriaCarousel'
import type { PaginaSobre } from '@/types'

export const metadata = {
  title: 'Sobre a Igreja',
}

export default async function SobrePage() {
  const [pagina, session] = await Promise.all([
    queryOne<PaginaSobre>('SELECT * FROM pagina_sobre WHERE id = 1').catch(() => null),
    getSession(),
  ])

  const appName = process.env.NEXT_PUBLIC_APP_NAME || 'Sistema Igreja'

  return (
    <div className="min-h-screen flex flex-col bg-slate-50">
      <HomeHeader session={session} appName={appName} />

      {/* Hero */}
      <div className="relative h-48 sm:h-72 bg-primary-800 overflow-hidden">
        {pagina?.imagem_url ? (
          <Image
            src={pagina.imagem_url}
            alt={pagina.titulo}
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

        <div className="absolute bottom-0 left-0 right-0 p-4 sm:p-6">
          <h1 className="text-2xl sm:text-4xl font-bold text-white drop-shadow-lg leading-tight">
            {pagina?.titulo || 'Sobre a Igreja'}
          </h1>
          {pagina?.subtitulo && (
            <p className="text-white/85 text-sm sm:text-base mt-1 line-clamp-2">
              {pagina.subtitulo}
            </p>
          )}
        </div>
      </div>

      <main className="flex-1 px-4 py-5 sm:py-8">
        <div className="max-w-3xl mx-auto space-y-6">
          {!pagina ||
          (!pagina.historia &&
            !pagina.missao &&
            !pagina.visao &&
            !pagina.valores &&
            !pagina.endereco &&
            !pagina.telefone) ? (
            <div className="bg-white rounded-2xl border border-dashed border-slate-200 p-8 text-center text-slate-400">
              <p className="font-medium text-sm">
                A página &quot;Sobre&quot; ainda não foi configurada.
              </p>
              <p className="text-xs mt-1">
                O administrador pode editar este conteúdo no painel.
              </p>
            </div>
          ) : null}

          {pagina?.historia && (
            <Bloco titulo="Nossa história" icon={<Clock className="w-5 h-5" />}>
              <p className="whitespace-pre-line">{pagina.historia}</p>
            </Bloco>
          )}

          {pagina?.galeria && pagina.galeria.length > 0 && (
            <SobreGaleriaCarousel imagens={pagina.galeria} />
          )}

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
            {pagina?.missao && (
              <CardMVV
                titulo="Missão"
                texto={pagina.missao}
                icon={<Target className="w-5 h-5" />}
              />
            )}
            {pagina?.visao && (
              <CardMVV
                titulo="Visão"
                texto={pagina.visao}
                icon={<Eye className="w-5 h-5" />}
              />
            )}
            {pagina?.valores && (
              <CardMVV
                titulo="Valores"
                texto={pagina.valores}
                icon={<Heart className="w-5 h-5" />}
              />
            )}
          </div>

          {(pagina?.endereco || pagina?.telefone || pagina?.email) && (
            <Bloco titulo="Contato" icon={<MapPin className="w-5 h-5" />}>
              <ul className="space-y-2 text-sm">
                {pagina.endereco && (
                  <li className="flex items-start gap-2">
                    <MapPin className="w-4 h-4 mt-0.5 text-primary-600 flex-shrink-0" />
                    <span>{pagina.endereco}</span>
                  </li>
                )}
                {pagina.telefone && (
                  <li className="flex items-center gap-2">
                    <Phone className="w-4 h-4 text-primary-600 flex-shrink-0" />
                    <a
                      href={`tel:${pagina.telefone.replace(/\D/g, '')}`}
                      className="hover:text-primary-700"
                    >
                      {pagina.telefone}
                    </a>
                  </li>
                )}
                {pagina.email && (
                  <li className="flex items-center gap-2">
                    <Mail className="w-4 h-4 text-primary-600 flex-shrink-0" />
                    <a href={`mailto:${pagina.email}`} className="hover:text-primary-700 break-all">
                      {pagina.email}
                    </a>
                  </li>
                )}
              </ul>

              {(pagina.instagram || pagina.facebook || pagina.youtube) && (
                <div className="flex gap-3 mt-4 pt-4 border-t border-slate-100">
                  {pagina.instagram && (
                    <a
                      href={pagina.instagram}
                      target="_blank"
                      rel="noopener"
                      className="w-10 h-10 rounded-lg bg-slate-100 hover:bg-pink-50 active:bg-pink-100 text-slate-600 hover:text-pink-600 flex items-center justify-center transition-colors"
                      aria-label="Instagram"
                    >
                      <Instagram className="w-5 h-5" />
                    </a>
                  )}
                  {pagina.facebook && (
                    <a
                      href={pagina.facebook}
                      target="_blank"
                      rel="noopener"
                      className="w-10 h-10 rounded-lg bg-slate-100 hover:bg-blue-50 active:bg-blue-100 text-slate-600 hover:text-blue-700 flex items-center justify-center transition-colors"
                      aria-label="Facebook"
                    >
                      <Facebook className="w-5 h-5" />
                    </a>
                  )}
                  {pagina.youtube && (
                    <a
                      href={pagina.youtube}
                      target="_blank"
                      rel="noopener"
                      className="w-10 h-10 rounded-lg bg-slate-100 hover:bg-red-50 active:bg-red-100 text-slate-600 hover:text-red-600 flex items-center justify-center transition-colors"
                      aria-label="YouTube"
                    >
                      <Youtube className="w-5 h-5" />
                    </a>
                  )}
                </div>
              )}
            </Bloco>
          )}
        </div>
      </main>
    </div>
  )
}

function Bloco({
  titulo,
  icon,
  children,
}: {
  titulo: string
  icon: React.ReactNode
  children: React.ReactNode
}) {
  return (
    <section className="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 sm:p-6">
      <div className="flex items-center gap-2 mb-3">
        <div className="w-9 h-9 rounded-lg bg-primary-50 text-primary-700 flex items-center justify-center">
          {icon}
        </div>
        <h2 className="text-lg font-bold text-slate-800">{titulo}</h2>
      </div>
      <div className="text-slate-600 text-sm leading-relaxed">{children}</div>
    </section>
  )
}

function CardMVV({
  titulo,
  texto,
  icon,
}: {
  titulo: string
  texto: string
  icon: React.ReactNode
}) {
  return (
    <div className="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 sm:p-5">
      <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-primary-700 to-primary-900 text-white flex items-center justify-center mb-2">
        {icon}
      </div>
      <h3 className="font-bold text-slate-800 mb-1">{titulo}</h3>
      <p className="text-slate-600 text-sm whitespace-pre-line leading-relaxed">{texto}</p>
    </div>
  )
}
