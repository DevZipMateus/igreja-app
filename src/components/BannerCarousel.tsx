'use client'

import { useState, useEffect, useCallback } from 'react'
import Image from 'next/image'
import Link from 'next/link'
import { ChevronLeft, ChevronRight, Calendar } from 'lucide-react'
import type { Banner } from '@/types'

interface BannerCarouselProps {
  banners: Banner[]
  intervalMs?: number
}

export default function BannerCarousel({ banners, intervalMs = 6000 }: BannerCarouselProps) {
  const [current, setCurrent] = useState(0)
  const [paused, setPaused] = useState(false)

  const total = banners.length

  const goTo = useCallback((idx: number) => {
    setCurrent(((idx % total) + total) % total)
  }, [total])

  const next = useCallback(() => goTo(current + 1), [current, goTo])
  const prev = useCallback(() => goTo(current - 1), [current, goTo])

  useEffect(() => {
    if (paused || total <= 1) return
    const id = setInterval(() => {
      setCurrent((c) => (c + 1) % total)
    }, intervalMs)
    return () => clearInterval(id)
  }, [paused, total, intervalMs])

  if (total === 0) {
    return (
      <section className="bg-gradient-to-br from-primary-800 via-primary-700 to-primary-900 text-white py-16 px-4">
        <div className="max-w-4xl mx-auto text-center">
          <Calendar className="w-12 h-12 mx-auto mb-3 text-gold-400 opacity-70" />
          <h2 className="text-2xl sm:text-3xl font-bold mb-2">Nenhum evento em destaque</h2>
          <p className="text-primary-100 text-sm">
            Em breve novidades sobre eventos da igreja serão exibidas aqui.
          </p>
        </div>
      </section>
    )
  }

  return (
    <section
      className="relative w-full bg-slate-900"
      onMouseEnter={() => setPaused(true)}
      onMouseLeave={() => setPaused(false)}
    >
      <div className="relative w-full h-[260px] sm:h-[380px] md:h-[460px] lg:h-[520px] overflow-hidden">
        {banners.map((banner, idx) => {
          const isActive = idx === current
          const content = (
            <>
              <Image
                src={banner.imagem_url}
                alt={banner.titulo}
                fill
                priority={idx === 0}
                sizes="100vw"
                className="object-cover"
              />
              <div className="absolute inset-0 bg-gradient-to-t from-black/70 via-black/30 to-transparent" />
              <div className="absolute inset-x-0 bottom-0 px-6 sm:px-12 pb-10 sm:pb-14 max-w-5xl mx-auto">
                <h2 className="text-white text-2xl sm:text-3xl md:text-4xl font-bold drop-shadow-lg mb-2">
                  {banner.titulo}
                </h2>
                {banner.descricao && (
                  <p className="text-white/90 text-sm sm:text-base max-w-2xl drop-shadow line-clamp-2">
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
                  {content}
                </Link>
              ) : (
                <div className="w-full h-full">{content}</div>
              )}
            </div>
          )
        })}

        {total > 1 && (
          <>
            <button
              type="button"
              onClick={prev}
              aria-label="Banner anterior"
              className="absolute left-3 sm:left-5 top-1/2 -translate-y-1/2 z-20 p-2 sm:p-3 rounded-full bg-black/40 hover:bg-black/60 text-white transition-colors backdrop-blur-sm"
            >
              <ChevronLeft className="w-5 h-5 sm:w-6 sm:h-6" />
            </button>
            <button
              type="button"
              onClick={next}
              aria-label="Próximo banner"
              className="absolute right-3 sm:right-5 top-1/2 -translate-y-1/2 z-20 p-2 sm:p-3 rounded-full bg-black/40 hover:bg-black/60 text-white transition-colors backdrop-blur-sm"
            >
              <ChevronRight className="w-5 h-5 sm:w-6 sm:h-6" />
            </button>

            <div className="absolute bottom-3 sm:bottom-5 left-1/2 -translate-x-1/2 z-20 flex gap-2">
              {banners.map((b, idx) => (
                <button
                  key={b.id}
                  type="button"
                  onClick={() => goTo(idx)}
                  aria-label={`Ir para banner ${idx + 1}`}
                  className={`h-2 rounded-full transition-all ${
                    idx === current ? 'w-8 bg-white' : 'w-2 bg-white/50 hover:bg-white/80'
                  }`}
                />
              ))}
            </div>
          </>
        )}
      </div>
    </section>
  )
}
