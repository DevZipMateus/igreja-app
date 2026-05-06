import { redirect } from 'next/navigation'
import Link from 'next/link'
import { getSession } from '@/lib/auth'
import { LayoutDashboard, Users, Church, BookOpen, Image as ImageIcon, LogOut, ChevronRight } from 'lucide-react'

const navItems = [
  { href: '/painel', label: 'Dashboard', icon: LayoutDashboard },
  { href: '/painel/usuarios', label: 'Usuários', icon: Users },
  { href: '/painel/ministerios', label: 'Ministérios', icon: Church },
  { href: '/painel/banners', label: 'Banners', icon: ImageIcon },
  { href: '/painel/pgms', label: 'PGMs', icon: BookOpen },
]

export default async function PainelLayout({ children }: { children: React.ReactNode }) {
  const session = await getSession()
  if (!session || session.role !== 'admin_master') {
    redirect('/')
  }

  return (
    <div className="min-h-screen flex flex-col md:flex-row bg-slate-50">
      {/* Sidebar Desktop */}
      <aside className="hidden md:flex flex-col w-64 bg-primary-900 text-white min-h-screen">
        <div className="px-6 py-5 border-b border-primary-800">
          <h2 className="font-bold text-lg">Painel Admin</h2>
          <p className="text-primary-300 text-xs mt-0.5 truncate">{session.nome}</p>
        </div>

        <nav className="flex-1 px-3 py-4 space-y-1">
          {navItems.map((item) => (
            <Link
              key={item.href}
              href={item.href}
              className="flex items-center gap-3 px-3 py-2.5 rounded-lg text-primary-100 hover:bg-primary-800 hover:text-white transition-colors text-sm font-medium group"
            >
              <item.icon className="w-4 h-4" />
              {item.label}
              <ChevronRight className="w-4 h-4 ml-auto opacity-0 group-hover:opacity-100 transition-opacity" />
            </Link>
          ))}
        </nav>

        <div className="px-3 py-4 border-t border-primary-800">
          <form action="/api/auth/logout" method="POST">
            <Link
              href="/"
              className="flex items-center gap-3 px-3 py-2.5 rounded-lg text-primary-300 hover:text-red-400 hover:bg-primary-800 transition-colors text-sm"
            >
              <LogOut className="w-4 h-4" />
              Sair
            </Link>
          </form>
        </div>
      </aside>

      {/* Mobile top bar */}
      <div className="md:hidden bg-primary-900 text-white px-4 py-3 flex items-center justify-between">
        <span className="font-bold">Painel Admin</span>
      </div>

      {/* Mobile bottom nav */}
      <nav className="md:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-slate-200 z-30 flex">
        {navItems.map((item) => (
          <Link
            key={item.href}
            href={item.href}
            className="flex-1 flex flex-col items-center py-2 text-slate-500 hover:text-primary-700 text-xs"
          >
            <item.icon className="w-5 h-5 mb-0.5" />
            {item.label}
          </Link>
        ))}
      </nav>

      {/* Conteúdo */}
      <main className="flex-1 overflow-auto pb-16 md:pb-0">{children}</main>
    </div>
  )
}
