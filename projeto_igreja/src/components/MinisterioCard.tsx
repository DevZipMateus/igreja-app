import Link from 'next/link'
import Image from 'next/image'
import type { Ministerio } from '@/types'

const gradients = [
  'from-blue-600 to-indigo-700',
  'from-purple-600 to-pink-700',
  'from-emerald-600 to-teal-700',
  'from-orange-500 to-red-600',
  'from-sky-500 to-blue-600',
  'from-amber-500 to-orange-600',
  'from-rose-500 to-pink-600',
  'from-cyan-500 to-sky-600',
]

function getGradient(slug: string): string {
  const sum = slug.split('').reduce((acc, c) => acc + c.charCodeAt(0), 0)
  return gradients[sum % gradients.length]
}

interface MinisterioCardProps {
  ministerio: Ministerio
}

export default function MinisterioCard({ ministerio }: MinisterioCardProps) {
  return (
    <Link
      href={`/ministerio/${ministerio.slug}`}
      className="group block rounded-2xl overflow-hidden shadow-sm border border-app-border bg-app-card active:scale-[0.97] transition-transform"
    >
      <div className="relative aspect-square overflow-hidden">
        {ministerio.imagem_capa ? (
          <Image
            src={ministerio.imagem_capa}
            alt={ministerio.nome}
            fill
            sizes="(max-width: 640px) 50vw, (max-width: 1024px) 33vw, 25vw"
            className="object-cover group-hover:scale-105 transition-transform duration-500"
          />
        ) : (
          <div className={`w-full h-full bg-gradient-to-br ${getGradient(ministerio.slug)} flex items-center justify-center`}>
            <span className="text-white text-5xl font-bold opacity-60">
              {ministerio.nome.charAt(0)}
            </span>
          </div>
        )}
        <div className="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent" />
        <div className="absolute inset-x-0 bottom-0 p-3">
          <h3 className="font-bold text-white text-sm sm:text-base leading-tight drop-shadow line-clamp-2">
            {ministerio.nome}
          </h3>
        </div>
      </div>
    </Link>
  )
}
