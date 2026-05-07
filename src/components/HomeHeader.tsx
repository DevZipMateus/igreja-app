'use client'

import { useState } from 'react'
import Link from 'next/link'
import Image from 'next/image'
import { useRouter } from 'next/navigation'
import { Church, LogOut, Settings, Users, ChevronDown, LogIn } from 'lucide-react'
import type { JWTPayload } from '@/types'

interface HomeHeaderProps {
  session: JWTPayload | null
  appName: string
  logoUrl?: string | null
  nomeIgreja?: string | null
  exibirNome?: boolean
}

export default function HomeHeader({
  session,
  appName,
  logoUrl,
  nomeIgreja,
  exibirNome = true,
}: HomeHeaderProps) {
  const [open, setOpen] = useState(false)
  const router = useRouter()

  const handleLogout = async () => {
    await fetch('/api/auth/logout', { method: 'POST' })
    setOpen(false)
    router.push('/')
    router.refresh()
  }

  const nomeExibido = nomeIgreja || appName

  return (
    <header className="bg-app-header border-b border-app-border sticky top-0 z-40 shadow-sm safe-pt">
      <div className="px-4">
        <div className="flex items-center justify-between h-16">
          <Link href="/" className="flex items-center gap-2.5 min-w-0">
            {logoUrl ? (
              <div className="relative w-11 h-11 flex-shrink-0 rounded-xl overflow-hidden bg-white">
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img
                  src={logoUrl}
                  alt={nomeExibido}
                  className="w-full h-full object-contain p-0.5"
                />
              </div>
            ) : (
              <div className="relative w-10 h-10 flex-shrink-0 rounded-full bg-primary-50 overflow-hidden flex items-center justify-center">
                <Church className="w-5 h-5 text-primary-700" aria-hidden />
              </div>
            )}
            {exibirNome && nomeExibido && (
              <span className="font-bold text-app-header-text text-base truncate">
                {nomeExibido}
              </span>
            )}
          </Link>

          {session ? (
            <div className="relative">
              <button
                onClick={() => setOpen(!open)}
                className="flex items-center gap-2 bg-slate-100 hover:bg-slate-200 active:scale-95 text-slate-700 px-3 py-2 rounded-full text-sm font-medium transition-all"
                aria-haspopup="menu"
                aria-expanded={open}
              >
                <div className="w-7 h-7 bg-primary-700 text-white rounded-full flex items-center justify-center text-xs font-bold">
                  {session.nome?.charAt(0).toUpperCase()}
                </div>
                <ChevronDown className="w-4 h-4" />
              </button>

              {open && (
                <>
                  <div className="fixed inset-0 z-10" onClick={() => setOpen(false)} />
                  <div className="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-slate-100 z-20 overflow-hidden" role="menu">
                    <div className="px-4 py-3 border-b border-slate-100">
                      <p className="text-xs text-slate-400">Logado como</p>
                      <p className="text-sm font-semibold text-slate-700 truncate">{session.nome}</p>
                    </div>
                    {session.role === 'admin_master' && (
                      <Link
                        href="/painel"
                        className="flex items-center gap-2 px-4 py-3 text-sm text-slate-700 hover:bg-slate-50"
                        onClick={() => setOpen(false)}
                      >
                        <Settings className="w-4 h-4" /> Painel Admin
                      </Link>
                    )}
                    {(session.role === 'lider' || session.role === 'admin_master') && (
                      <Link
                        href="/lider"
                        className="flex items-center gap-2 px-4 py-3 text-sm text-slate-700 hover:bg-slate-50"
                        onClick={() => setOpen(false)}
                      >
                        <Users className="w-4 h-4" /> Área do Líder
                      </Link>
                    )}
                    <Link
                      href="/pgms"
                      className="flex items-center gap-2 px-4 py-3 text-sm text-slate-700 hover:bg-slate-50"
                      onClick={() => setOpen(false)}
                    >
                      <Users className="w-4 h-4" /> PGMs
                    </Link>
                    <button
                      onClick={handleLogout}
                      className="w-full flex items-center gap-2 px-4 py-3 text-sm text-red-600 hover:bg-red-50 border-t border-slate-100"
                    >
                      <LogOut className="w-4 h-4" /> Sair
                    </button>
                  </div>
                </>
              )}
            </div>
          ) : (
            <Link
              href="/login"
              className="inline-flex items-center gap-1.5 bg-primary-700 hover:bg-primary-800 active:scale-95 text-white text-sm font-semibold px-4 py-2 rounded-full transition-all"
            >
              <LogIn className="w-4 h-4" />
              Entrar
            </Link>
          )}
        </div>
      </div>
    </header>
  )
}
