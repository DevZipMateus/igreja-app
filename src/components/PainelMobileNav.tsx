'use client'

import { useState, useEffect } from 'react'
import Link from 'next/link'
import { usePathname } from 'next/navigation'
import {
  Menu,
  X,
  LayoutDashboard,
  Users,
  Church,
  Image as ImageIcon,
  BookOpen,
  LogOut,
  Home,
  ChevronRight,
  Info,
  Palette,
  Database,
} from 'lucide-react'

const navItems = [
  { href: '/painel', label: 'Dashboard', icon: LayoutDashboard, exact: true },
  { href: '/painel/usuarios', label: 'Usuários', icon: Users },
  { href: '/painel/ministerios', label: 'Ministérios', icon: Church },
  { href: '/painel/banners', label: 'Banners e Eventos', icon: ImageIcon },
  { href: '/painel/sobre', label: 'Sobre a Igreja', icon: Info },
  { href: '/painel/pgms', label: 'PGMs', icon: BookOpen },
  { href: '/painel/tema', label: 'Aparência', icon: Palette },
  { href: '/painel/backup', label: 'Backup e Segurança', icon: Database },
]

interface Props {
  nome: string
}

export default function PainelMobileNav({ nome }: Props) {
  const [open, setOpen] = useState(false)
  const pathname = usePathname()

  // Fecha ao navegar
  useEffect(() => {
    setOpen(false)
  }, [pathname])

  // Bloqueia scroll do body quando aberto
  useEffect(() => {
    document.body.style.overflow = open ? 'hidden' : ''
    return () => {
      document.body.style.overflow = ''
    }
  }, [open])

  const isActive = (href: string, exact?: boolean) =>
    exact ? pathname === href : pathname.startsWith(href)

  const currentTitle =
    navItems.find((i) =>
      i.exact ? pathname === i.href : pathname.startsWith(i.href)
    )?.label || 'Painel'

  return (
    <>
      <header className="md:hidden bg-primary-900 text-white sticky top-0 z-30 safe-pt shadow-md">
        <div className="px-4 py-3 flex items-center justify-between gap-3">
          <button
            onClick={() => setOpen(true)}
            className="w-11 h-11 flex items-center justify-center rounded-lg active:bg-primary-800 transition-colors -ml-2"
            aria-label="Abrir menu"
            aria-expanded={open}
          >
            <Menu className="w-6 h-6" />
          </button>

          <div className="flex-1 min-w-0 text-center">
            <p className="font-bold text-base leading-tight truncate">{currentTitle}</p>
            <p className="text-primary-300 text-[11px] truncate">{nome}</p>
          </div>

          <Link
            href="/"
            className="w-11 h-11 flex items-center justify-center rounded-lg active:bg-primary-800 transition-colors -mr-2"
            aria-label="Voltar para home"
          >
            <Home className="w-5 h-5" />
          </Link>
        </div>
      </header>

      {/* Overlay */}
      {open && (
        <div
          onClick={() => setOpen(false)}
          className="md:hidden fixed inset-0 bg-black/60 backdrop-blur-sm z-40 animate-in fade-in duration-200"
          aria-hidden
        />
      )}

      {/* Drawer */}
      <aside
        className={`md:hidden fixed top-0 bottom-0 left-0 w-[82%] max-w-xs bg-primary-900 text-white z-50 shadow-2xl flex flex-col safe-pt safe-pb transition-transform duration-300 ${
          open ? 'translate-x-0' : '-translate-x-full'
        }`}
        role="dialog"
        aria-label="Menu administrativo"
      >
        <div className="px-5 py-4 border-b border-primary-800 flex items-start justify-between gap-3">
          <div className="min-w-0">
            <h2 className="font-bold text-lg leading-tight">Painel Admin</h2>
            <p className="text-primary-300 text-xs mt-0.5 truncate">{nome}</p>
          </div>
          <button
            onClick={() => setOpen(false)}
            className="w-9 h-9 flex items-center justify-center rounded-lg active:bg-primary-800 -mt-1"
            aria-label="Fechar menu"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        <nav className="flex-1 overflow-y-auto px-3 py-3 space-y-1">
          {navItems.map((item) => {
            const active = isActive(item.href, item.exact)
            return (
              <Link
                key={item.href}
                href={item.href}
                className={`flex items-center gap-3 px-3 py-3 rounded-lg text-sm font-medium transition-colors ${
                  active
                    ? 'bg-primary-700 text-white'
                    : 'text-primary-100 active:bg-primary-800'
                }`}
              >
                <item.icon className="w-5 h-5 flex-shrink-0" />
                <span className="flex-1">{item.label}</span>
                <ChevronRight className="w-4 h-4 opacity-60" />
              </Link>
            )
          })}
        </nav>

        <div className="px-3 py-3 border-t border-primary-800 space-y-1">
          <Link
            href="/"
            className="flex items-center gap-3 px-3 py-3 rounded-lg text-sm text-primary-200 active:bg-primary-800"
          >
            <Home className="w-5 h-5 flex-shrink-0" />
            <span>Home do app</span>
          </Link>
          <Link
            href="/"
            className="flex items-center gap-3 px-3 py-3 rounded-lg text-sm text-red-300 active:bg-primary-800 active:text-red-200"
          >
            <LogOut className="w-5 h-5 flex-shrink-0" />
            <span>Sair</span>
          </Link>
        </div>
      </aside>
    </>
  )
}
