'use client'

import { useState, useEffect, useCallback } from 'react'
import Image from 'next/image'
import Link from 'next/link'
import { ChevronLeft, ChevronRight, Calendar, X, Maximize2 } from 'lucide-react'
import type { Banner } from '@/types'

interface BannerCarouselProps {
  banners: Banner[]
  intervalMs?: number
}

export default function BannerCarousel({ banners, intervalMs = 3000 }: BannerCarouselProps) {
  const [current, setCurrent] = useState(0)
  const [paused, setPaused] = useState(false)
  const [lightbox, setLightbox] = useState<Banner | null>(null)

  const total = banners.length

  const goTo = useCallback(
    (idx: number) => {
      if (total === 0) return
      setCurrent(((idx % total) + total) % total)
    },
    [total]
  )

  const next = useCallback(() => goTo(current + 1), [current, goTo])
  const prev = useCallback(() => goTo(current - 1), [current, goTo])

  useEffect(() => {
    if (paused || lightbox || total <= 1) return
    const id = setInterval(() => {
      setCurrent((c) => (c + 1) % total)
    }, intervalMs)
    return () => clearInterval(id)
  }, [paused, lightbox, total, intervalMs])

  // Esc fecha lightbox
  useEffect(() => {
    if (!lightbox) return
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') setLightbox(null)
    }
    document.addEventListener('keydown', onKey)
    document.body.style.overflow = 'hidden'
    return () => {
      document.removeEventListener('keydown', onKey)
      document.body.style.overflow = ''
    }
  }, [lightbox])

  if (total === 0) {
    return (
      <section className="px-4 pt-4">
        <div className="rounded-2xl bg-gradient-to-br from-primary-800 via-primary-700 to-primary-900 text-white p-6 text-center">
          <Calendar className="w-10 h-10 mx-auto mb-2 text-gold-400 opacity-80" />
          <p className="font-semibold">Nenhum evento em destaque</p>
          <p className="text-primary-100 text-xs mt-1">
            Em breve novidades aparecerão por aqui.
          </p>
        </div>
      </section>
    )
  }

  return (
    <>
      <section
        className="relative w-full px-4 pt-4"
        onMouseEnter={() => setPaused(true)}
        onMouseLeave={() => setPaused(false)}
      >
        <div className="relative w-full aspect-[16/9] sm:aspect-[21/9] md:aspect-[5/2] rounded-2xl overflow-hidden bg-slate-900 shadow-sm">
          {banners.map((banner, idx) => {
            const isActive = idx === current
            const inner = (
              <>
                <Image
                  src={banner.imagem_url}
                  alt={banner.titulo}
                  fill
                  priority={idx === 0}
                  sizes="100vw"
                  className="object-cover"
                />
                <div className="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent" />
                <div className="absolute inset-x-0 bottom-0 px-4 sm:px-6 pb-4 sm:pb-6 pointer-events-none">
                  <h2 className="text-white text-lg sm:text-2xl md:text-3xl font-bold drop-shadow-lg leading-tight">
                    {banner.titulo}
                  </h2>
                  {banner.descricao && (
                    <p className="text-white/90 text-xs sm:text-sm max-w-2xl drop-shadow line-clamp-2 mt-1">
                      {banner.descricao}
                    </p>
                  )}
                </div>
              </>
            )

            return (
              <div
                key={banner.id}
                className={`absolute inset-0 transition-opacity duration-700 ease-in-out ${
                  isActive ? 'opacity-100 z-10' : 'opacity-0 z-0 pointer-events-none'
                }`}
                aria-hidden={!isActive}
              >
                {banner.link_url ? (
                  <Link href={banner.link_url} className="block w-full h-full">
                    {inner}
                  </Link>
                ) : (
                  <button
                    type="button"
                    onClick={() => setLightbox(banner)}
                    aria-label={`Expandir banner ${banner.titulo}`}
                    className="block w-full h-full text-left cursor-zoom-in"
                  >
                    {inner}
                  </button>
                )}
              </div>
            )
          })}

          {/* Botão expandir (só aparece no banner ativo, sobre o conteúdo) */}
          {!banners[current]?.link_url && (
            <button
              type="button"
              onClick={() => setLightbox(banners[current])}
              aria-label="Expandir imagem"
              className="absolute top-2 right-2 sm:top-3 sm:right-3 z-20 w-9 h-9 rounded-full bg-black/45 hover:bg-black/65 text-white flex items-center justify-center backdrop-blur-sm transition-colors"
            >
              <Maximize2 className="w-4 h-4" />
            </button>
          )}

          {total > 1 && (
            <>
              <button
                type="button"
                onClick={prev}
                aria-label="Banner anterior"
                className="hidden sm:block absolute left-3 sm:left-5 top-1/2 -translate-y-1/2 z-20 p-2 sm:p-3 rounded-full bg-black/40 hover:bg-black/60 text-white transition-colors backdrop-blur-sm"
              >
                <ChevronLeft className="w-5 h-5 sm:w-6 sm:h-6" />
              </button>
              <button
                type="button"
                onClick={next}
                aria-label="Próximo banner"
                className="hidden sm:block absolute right-3 sm:right-5 top-1/2 -translate-y-1/2 z-20 p-2 sm:p-3 rounded-full bg-black/40 hover:bg-black/60 text-white transition-colors backdrop-blur-sm"
              >
                <ChevronRight className="w-5 h-5 sm:w-6 sm:h-6" />
              </button>

              <div className="absolute bottom-2 sm:bottom-4 left-1/2 -translate-x-1/2 z-20 flex gap-1.5">
                {banners.map((b, idx) => (
                  <button
                    key={b.id}
                    type="button"
                    onClick={() => goTo(idx)}
                    aria-label={`Ir para banner ${idx + 1}`}
                    className={`h-1.5 rounded-full transition-all ${
                      idx === current ? 'w-6 bg-white' : 'w-1.5 bg-white/60 hover:bg-white/80'
                    }`}
                  />
                ))}
              </div>
            </>
          )}
        </div>
      </section>

      {/* Lightbox */}
      {lightbox && (
        <div
          className="fixed inset-0 z-50 bg-black/90 backdrop-blur-sm flex items-center justify-center p-4 animate-in fade-in duration-200"
          onClick={() => setLightbox(null)}
        >
          <button
            type="button"
            onClick={() => setLightbox(null)}
            aria-label="Fechar"
            className="absolute top-4 right-4 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center backdrop-blur-sm safe-pt"
          >
            <X className="w-6 h-6" />
          </button>

          <div
            className="relative w-full max-w-5xl max-h-[90vh] flex flex-col"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="relative flex-1 flex items-center justify-center overflow-hidden">
              <Image
                src={lightbox.imagem_url}
                alt={lightbox.titulo}
                width={1920}
                height={1080}
                className="max-w-full max-h-[80vh] w-auto h-auto object-contain rounded-xl"
                sizes="100vw"
              />
            </div>
            <div className="text-center mt-4 text-white">
              <h3 className="text-xl sm:text-2xl font-bold drop-shadow">{lightbox.titulo}</h3>
              {lightbox.descricao && (
                <p className="text-sm sm:text-base text-white/85 mt-1 max-w-2xl mx-auto">
                  {lightbox.descricao}
                </p>
              )}
            </div>
          </div>
        </div>
      )}
    </>
  )
}
