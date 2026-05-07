import { redirect } from 'next/navigation'
import Link from 'next/link'
import { getSession } from '@/lib/auth'
import {
  LayoutDashboard,
  Users,
  Church,
  BookOpen,
  Image as ImageIcon,
  LogOut,
  ChevronRight,
} from 'lucide-react'

const navItems = [
  { href: '/painel', label: 'Início', fullLabel: 'Dashboard', icon: LayoutDashboard },
  { href: '/painel/usuarios', label: 'Usuários', fullLabel: 'Usuários', icon: Users },
  { href: '/painel/ministerios', label: 'Minist.', fullLabel: 'Ministérios', icon: Church },
  { href: '/painel/banners', label: 'Banners', fullLabel: 'Banners', icon: ImageIcon },
  { href: '/painel/pgms', label: 'PGMs', fullLabel: 'PGMs', icon: BookOpen },
]

export default async function PainelLayout({ children }: { children: React.ReactNode }) {
  const session = await getSession()
  if (!session || session.role !== 'admin_master') {
    redirect('/')
  }

  return (
    <div className="min-h-screen flex flex-col md:flex-row bg-slate-50">
      {/* Sidebar Desktop */}
      <aside className="hidden md:flex flex-col w-64 bg-primary-900 text-white min-h-screen sticky top-0">
        <div className="px-6 py-5 border-b border-primary-800">
          <h2 className="font-bold text-lg">Painel Admin</h2>
          <p className="text-primary-300 text-xs mt-0.5 truncate">{session.nome}</p>
        </div>

        <nav className="flex-1 px-3 py-4 space-y-1">
          {navItems.map((item) => (
            <Link
              key={item.href}
              href={item.href}
              className="flex items-center gap-3 px-3 py-2.5 rounded-lg text-primary-100 hover:bg-primary-800 hover:text-white active:bg-primary-700 transition-colors text-sm font-medium group"
            >
              <item.icon className="w-4 h-4" />
              {item.fullLabel}
              <ChevronRight className="w-4 h-4 ml-auto opacity-0 group-hover:opacity-100 transition-opacity" />
            </Link>
          ))}
        </nav>

        <div className="px-3 py-4 border-t border-primary-800">
          <Link
            href="/"
            className="flex items-center gap-3 px-3 py-2.5 rounded-lg text-primary-300 hover:text-red-400 hover:bg-primary-800 transition-colors text-sm"
          >
            <LogOut className="w-4 h-4" />
            Sair
          </Link>
        </div>
      </aside>

      {/* Mobile top bar (sticky com safe area) */}
      <header className="md:hidden bg-primary-900 text-white sticky top-0 z-30 safe-pt shadow-md">
        <div className="px-4 py-3 flex items-center justify-between">
          <div className="min-w-0">
            <p className="font-bold text-sm leading-tight">Painel Admin</p>
            <p className="text-primary-300 text-[11px] truncate">{session.nome}</p>
          </div>
          <Link
            href="/"
            className="text-primary-200 hover:text-white text-sm"
            aria-label="Sair do painel"
          >
            <LogOut className="w-5 h-5" />
          </Link>
        </div>
      </header>

      {/* Conteúdo */}
      <main className="flex-1 overflow-x-hidden pb-[calc(72px+env(safe-area-inset-bottom))] md:pb-0">
        {children}
      </main>

      {/* Mobile bottom nav (fixo, com safe area) */}
      <nav
        className="md:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-slate-200 z-40 flex safe-pb shadow-[0_-4px_12px_rgba(0,0,0,0.04)]"
        aria-label="Navegação principal"
      >
        {navItems.map((item) => (
          <Link
            key={item.href}
            href={item.href}
            className="flex-1 flex flex-col items-center justify-center py-2.5 text-slate-500 active:text-primary-700 hover:text-primary-700 text-[10px] sm:text-xs gap-0.5 min-h-[60px] active:scale-95 transition-transform"
          >
            <item.icon className="w-5 h-5" />
            <span className="truncate max-w-full">{item.label}</span>
          </Link>
        ))}
      </nav>
    </div>
  )
}
