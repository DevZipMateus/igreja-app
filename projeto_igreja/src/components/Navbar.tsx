'use client'

import { useState } from 'react'
import Link from 'next/link'
import { useRouter } from 'next/navigation'
import { Church, Menu, X, LogOut, Settings, Users, ChevronDown } from 'lucide-react'
import type { JWTPayload } from '@/types'

interface NavbarProps {
  session: JWTPayload | null
}

export default function Navbar({ session }: NavbarProps) {
  const [mobileOpen, setMobileOpen] = useState(false)
  const [dropdownOpen, setDropdownOpen] = useState(false)
  const router = useRouter()

  const handleLogout = async () => {
    await fetch('/api/auth/logout', { method: 'POST' })
    router.push('/')
    router.refresh()
  }

  const appName = process.env.NEXT_PUBLIC_APP_NAME || 'Sistema Igreja'

  return (
    <nav className="bg-white border-b border-slate-200 sticky top-0 z-40 shadow-sm">
      <div className="max-w-6xl mx-auto px-4 sm:px-6">
        <div className="flex items-center justify-between h-16">
          {/* Logo */}
          <Link href="/" className="flex items-center gap-2 font-bold text-primary-700 text-lg">
            <Church className="w-6 h-6" />
            <span className="hidden sm:inline">{appName}</span>
          </Link>

          {/* Desktop nav */}
          <div className="hidden md:flex items-center gap-6">
            <Link href="/" className="text-slate-600 hover:text-primary-700 font-medium text-sm transition-colors">
              Home
            </Link>
            {session && (
              <Link href="/pgms" className="text-slate-600 hover:text-primary-700 font-medium text-sm transition-colors">
                PGMs
              </Link>
            )}
          </div>

          {/* Desktop actions */}
          <div className="hidden md:flex items-center gap-3">
            {session ? (
              <div className="relative">
                <button
                  onClick={() => setDropdownOpen(!dropdownOpen)}
                  className="flex items-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-2 rounded-lg text-sm font-medium transition-colors"
                >
                  <div className="w-7 h-7 bg-primary-700 text-white rounded-full flex items-center justify-center text-xs font-bold">
                    {session.nome?.charAt(0).toUpperCase()}
                  </div>
                  <span className="max-w-[120px] truncate">{session.nome}</span>
                  <ChevronDown className="w-4 h-4" />
                </button>

                {dropdownOpen && (
                  <>
                    <div className="fixed inset-0 z-10" onClick={() => setDropdownOpen(false)} />
                    <div className="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-slate-100 z-20 overflow-hidden">
                      {session.role === 'admin_master' && (
                        <Link
                          href="/painel"
                          className="flex items-center gap-2 px-4 py-3 text-sm text-slate-700 hover:bg-slate-50"
                          onClick={() => setDropdownOpen(false)}
                        >
                          <Settings className="w-4 h-4" />
                          Painel Admin
                        </Link>
                      )}
                      {(session.role === 'lider' || session.role === 'admin_master') && (
                        <Link
                          href="/lider"
                          className="flex items-center gap-2 px-4 py-3 text-sm text-slate-700 hover:bg-slate-50"
                          onClick={() => setDropdownOpen(false)}
                        >
                          <Users className="w-4 h-4" />
                          Área do Líder
                        </Link>
                      )}
                      <button
                        onClick={() => { handleLogout(); setDropdownOpen(false) }}
                        className="w-full flex items-center gap-2 px-4 py-3 text-sm text-red-600 hover:bg-red-50 border-t border-slate-100"
                      >
                        <LogOut className="w-4 h-4" />
                        Sair
                      </button>
                    </div>
                  </>
                )}
              </div>
            ) : (
              <Link href="/login" className="btn-primary text-sm px-4 py-2">
                Entrar
              </Link>
            )}
          </div>

          {/* Mobile hamburger */}
          <button
            className="md:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100"
            onClick={() => setMobileOpen(!mobileOpen)}
          >
            {mobileOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
          </button>
        </div>
      </div>

      {/* Mobile menu */}
      {mobileOpen && (
        <div className="md:hidden bg-white border-t border-slate-100 px-4 py-4 space-y-2">
          <Link
            href="/"
            className="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50 font-medium"
            onClick={() => setMobileOpen(false)}
          >
            Home
          </Link>
          {session && (
            <Link
              href="/pgms"
              className="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50 font-medium"
              onClick={() => setMobileOpen(false)}
            >
              PGMs
            </Link>
          )}
          {session ? (
            <>
              {session.role === 'admin_master' && (
                <Link
                  href="/painel"
                  className="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50 font-medium"
                  onClick={() => setMobileOpen(false)}
                >
                  Painel Admin
                </Link>
              )}
              {(session.role === 'lider' || session.role === 'admin_master') && (
                <Link
                  href="/lider"
                  className="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50 font-medium"
                  onClick={() => setMobileOpen(false)}
                >
                  Área do Líder
                </Link>
              )}
              <button
                onClick={() => { handleLogout(); setMobileOpen(false) }}
                className="w-full text-left px-3 py-2 rounded-lg text-red-600 hover:bg-red-50 font-medium"
              >
                Sair
              </button>
            </>
          ) : (
            <Link
              href="/login"
              className="block btn-primary text-sm"
              onClick={() => setMobileOpen(false)}
            >
              Entrar
            </Link>
          )}
        </div>
      )}
    </nav>
  )
}
