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
    <section
      className="relative w-full px-4 pt-4"
      onMouseEnter={() => setPaused(true)}
      onMouseLeave={() => setPaused(false)}
    >
      <div className="relative w-full aspect-[16/9] sm:aspect-[21/9] md:aspect-[5/2] rounded-2xl overflow-hidden bg-slate-900 shadow-sm">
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
              <div className="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent" />
              <div className="absolute inset-x-0 bottom-0 px-4 sm:px-6 pb-4 sm:pb-6">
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
  )
}
