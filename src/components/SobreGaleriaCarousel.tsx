'use client'

import { useState, useEffect, useCallback } from 'react'
import Image from 'next/image'
import { ChevronLeft, ChevronRight, X, Maximize2, Images } from 'lucide-react'

interface Props {
  imagens: string[]
  intervalMs?: number
}

export default function SobreGaleriaCarousel({ imagens, intervalMs = 3000 }: Props) {
  const [current, setCurrent] = useState(0)
  const [paused, setPaused] = useState(false)
  const [lightbox, setLightbox] = useState<number | null>(null)
  const total = imagens.length

  const goTo = useCallback(
    (idx: number) => {
      if (total === 0) return
      setCurrent(((idx % total) + total) % total)
    },
    [total]
  )

  const next = useCallback(() => goTo(current + 1), [current, goTo])
  const prev = useCallback(() => goTo(current - 1), [current, goTo])

  // Auto-rotate
  useEffect(() => {
    if (paused || lightbox !== null || total <= 1) return
    const id = setInterval(() => {
      setCurrent((c) => (c + 1) % total)
    }, intervalMs)
    return () => clearInterval(id)
  }, [paused, lightbox, total, intervalMs])

  // Esc + setas no lightbox
  useEffect(() => {
    if (lightbox === null) return
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') setLightbox(null)
      else if (e.key === 'ArrowRight') setLightbox((i) => (i === null ? null : (i + 1) % total))
      else if (e.key === 'ArrowLeft')
        setLightbox((i) => (i === null ? null : (i - 1 + total) % total))
    }
    document.addEventListener('keydown', onKey)
    document.body.style.overflow = 'hidden'
    return () => {
      document.removeEventListener('keydown', onKey)
      document.body.style.overflow = ''
    }
  }, [lightbox, total])

  if (total === 0) return null

  return (
    <>
      <section className="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 sm:p-6">
        <div className="flex items-center gap-2 mb-3">
          <div className="w-9 h-9 rounded-lg bg-primary-50 text-primary-700 flex items-center justify-center">
            <Images className="w-5 h-5" />
          </div>
          <h2 className="text-lg font-bold text-slate-800">Galeria</h2>
        </div>

        <div
          className="relative w-full aspect-video rounded-xl overflow-hidden bg-slate-100"
          onMouseEnter={() => setPaused(true)}
          onMouseLeave={() => setPaused(false)}
        >
          {imagens.map((src, idx) => (
            <button
              type="button"
              key={src + idx}
              onClick={() => setLightbox(idx)}
              aria-label={`Expandir foto ${idx + 1}`}
              className={`absolute inset-0 w-full h-full text-left cursor-zoom-in transition-opacity duration-700 ease-in-out ${
                idx === current ? 'opacity-100 z-10' : 'opacity-0 z-0 pointer-events-none'
              }`}
              aria-hidden={idx !== current}
            >
              <Image
                src={src}
                alt={`Foto ${idx + 1}`}
                fill
                priority={idx === 0}
                sizes="(max-width: 768px) 100vw, 800px"
                className="object-cover"
              />
            </button>
          ))}

          <button
            type="button"
            onClick={() => setLightbox(current)}
            aria-label="Expandir imagem"
            className="absolute top-2 right-2 sm:top-3 sm:right-3 z-20 w-9 h-9 rounded-full bg-black/45 hover:bg-black/65 text-white flex items-center justify-center backdrop-blur-sm"
          >
            <Maximize2 className="w-4 h-4" />
          </button>

          {total > 1 && (
            <>
              <button
                type="button"
                onClick={prev}
                aria-label="Foto anterior"
                className="hidden sm:flex absolute left-3 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-black/40 hover:bg-black/60 text-white items-center justify-center backdrop-blur-sm"
              >
                <ChevronLeft className="w-5 h-5" />
              </button>
              <button
                type="button"
                onClick={next}
                aria-label="Próxima foto"
                className="hidden sm:flex absolute right-3 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-black/40 hover:bg-black/60 text-white items-center justify-center backdrop-blur-sm"
              >
                <ChevronRight className="w-5 h-5" />
              </button>

              <div className="absolute bottom-3 left-1/2 -translate-x-1/2 z-20 flex gap-1.5">
                {imagens.map((src, idx) => (
                  <button
                    key={src + idx}
                    type="button"
                    onClick={() => goTo(idx)}
                    aria-label={`Foto ${idx + 1}`}
                    className={`h-1.5 rounded-full transition-all ${
                      idx === current ? 'w-6 bg-white' : 'w-1.5 bg-white/60 hover:bg-white/80'
                    }`}
                  />
                ))}
              </div>
            </>
          )}
        </div>

        {/* Thumbnails (somente em telas maiores) */}
        {total > 1 && (
          <div className="hidden sm:grid grid-cols-6 lg:grid-cols-8 gap-2 mt-3">
            {imagens.map((src, idx) => (
              <button
                key={src + idx + 'thumb'}
                type="button"
                onClick={() => goTo(idx)}
                aria-label={`Selecionar foto ${idx + 1}`}
                className={`relative aspect-square rounded-md overflow-hidden ring-2 transition-all ${
                  idx === current
                    ? 'ring-primary-600 opacity-100'
                    : 'ring-transparent opacity-70 hover:opacity-100'
                }`}
              >
                <Image
                  src={src}
                  alt=""
                  fill
                  sizes="80px"
                  className="object-cover"
                />
              </button>
            ))}
          </div>
        )}
      </section>

      {/* Lightbox */}
      {lightbox !== null && (
        <div
          className="fixed inset-0 z-50 bg-black/95 backdrop-blur-sm flex items-center justify-center animate-in fade-in duration-200"
          onClick={() => setLightbox(null)}
        >
          <button
            type="button"
            onClick={() => setLightbox(null)}
            aria-label="Fechar"
            className="absolute top-4 right-4 z-30 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center backdrop-blur-sm safe-pt"
          >
            <X className="w-6 h-6" />
          </button>

          {total > 1 && (
            <>
              <button
                type="button"
                onClick={(e) => {
                  e.stopPropagation()
                  setLightbox((i) => (i === null ? null : (i - 1 + total) % total))
                }}
                aria-label="Anterior"
                className="absolute left-2 sm:left-6 top-1/2 -translate-y-1/2 z-30 w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center backdrop-blur-sm"
              >
                <ChevronLeft className="w-6 h-6" />
              </button>
              <button
                type="button"
                onClick={(e) => {
                  e.stopPropagation()
                  setLightbox((i) => (i === null ? null : (i + 1) % total))
                }}
                aria-label="Próxima"
                className="absolute right-2 sm:right-6 top-1/2 -translate-y-1/2 z-30 w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center backdrop-blur-sm"
              >
                <ChevronRight className="w-6 h-6" />
              </button>
            </>
          )}

          <div
            className="relative w-full max-w-5xl max-h-[90vh] px-4 sm:px-12 flex items-center justify-center"
            onClick={(e) => e.stopPropagation()}
          >
            <Image
              src={imagens[lightbox]}
              alt={`Foto ${lightbox + 1}`}
              width={1920}
              height={1080}
              sizes="100vw"
              className="max-w-full max-h-[85vh] w-auto h-auto object-contain rounded-xl"
            />
          </div>

          <div className="absolute bottom-4 left-1/2 -translate-x-1/2 text-white/80 text-sm font-medium">
            {lightbox + 1} / {total}
          </div>
        </div>
      )}
    </>
  )
}
