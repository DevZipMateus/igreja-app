import Link from 'next/link'
import Image from 'next/image'
import { ArrowRight } from 'lucide-react'
import type { Ministerio } from '@/types'

const gradients = [
  'from-blue-600 to-indigo-700',
  'from-purple-600 to-pink-700',
  'from-emerald-600 to-teal-700',
  'from-orange-500 to-red-600',
  'from-sky-500 to-blue-600',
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
    <div className="card group hover:shadow-md transition-all duration-300 hover:-translate-y-0.5">
      {/* Imagem ou gradiente fallback */}
      <div className="relative h-44 overflow-hidden">
        {ministerio.imagem_capa ? (
          <Image
            src={ministerio.imagem_capa}
            alt={ministerio.nome}
            fill
            className="object-cover group-hover:scale-105 transition-transform duration-500"
          />
        ) : (
          <div className={`w-full h-full bg-gradient-to-br ${getGradient(ministerio.slug)} flex items-center justify-center`}>
            <span className="text-white text-4xl font-bold opacity-50">
              {ministerio.nome.charAt(0)}
            </span>
          </div>
        )}
        <div className="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent" />
        <div className="absolute bottom-3 left-3">
          <span className="badge bg-white/90 text-slate-700 font-semibold">
            {ministerio.nome}
          </span>
        </div>
      </div>

      {/* Conteúdo */}
      <div className="p-4">
        <h3 className="font-bold text-slate-800 text-lg mb-1">{ministerio.nome}</h3>
        {ministerio.descricao && (
          <p className="text-slate-500 text-sm line-clamp-2 mb-4">
            {ministerio.descricao}
          </p>
        )}
        <Link
          href={`/ministerio/${ministerio.slug}`}
          className="btn-primary text-sm"
        >
          Ver agenda
          <ArrowRight className="w-4 h-4" />
        </Link>
      </div>
    </div>
  )
}
