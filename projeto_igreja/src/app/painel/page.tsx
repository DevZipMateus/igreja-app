import { query, queryOne } from '@/lib/db'
import { Users, Church, Calendar, BookOpen } from 'lucide-react'
import type { User } from '@/types'

interface Stats {
  total: string
}

export const metadata = {
  title: 'Dashboard',
}

export default async function PainelPage() {
  const [
    statsUsuarios,
    statsMinisterios,
    statsAgendas,
    statsPgms,
    usuariosRecentes,
  ] = await Promise.all([
    queryOne<Stats>('SELECT COUNT(*) AS total FROM users').catch(() => ({ total: '0' })),
    queryOne<Stats>('SELECT COUNT(*) AS total FROM ministerios').catch(() => ({ total: '0' })),
    queryOne<Stats>('SELECT COUNT(*) AS total FROM agendas').catch(() => ({ total: '0' })),
    queryOne<Stats>('SELECT COUNT(*) AS total FROM pgms').catch(() => ({ total: '0' })),
    query<User>(
      `SELECT id, nome_completo, login, role, created_at FROM users ORDER BY created_at DESC LIMIT 5`
    ).catch(() => [] as User[]),
  ])

  const cards = [
    { label: 'Usuários', value: statsUsuarios?.total || '0', icon: Users, color: 'bg-blue-500' },
    { label: 'Ministérios', value: statsMinisterios?.total || '0', icon: Church, color: 'bg-indigo-500' },
    { label: 'Eventos', value: statsAgendas?.total || '0', icon: Calendar, color: 'bg-emerald-500' },
    { label: 'PGMs', value: statsPgms?.total || '0', icon: BookOpen, color: 'bg-amber-500' },
  ]

  const roleLabel: Record<string, string> = {
    admin_master: 'Admin',
    lider: 'Líder',
    membro: 'Membro',
  }

  const roleBadge: Record<string, string> = {
    admin_master: 'bg-purple-100 text-purple-700',
    lider: 'bg-blue-100 text-blue-700',
    membro: 'bg-slate-100 text-slate-600',
  }

  return (
    <div className="p-4 sm:p-6 max-w-5xl mx-auto">
      <div className="mb-5 sm:mb-8">
        <h1 className="section-title">Dashboard</h1>
        <p className="text-slate-500 text-sm">Visão geral do sistema</p>
      </div>

      {/* Cards de estatísticas */}
      <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6 sm:mb-8">
        {cards.map((card) => (
          <div key={card.label} className="card p-4 sm:p-5">
            <div className={`w-9 h-9 sm:w-10 sm:h-10 ${card.color} rounded-lg flex items-center justify-center mb-2 sm:mb-3`}>
              <card.icon className="w-5 h-5 text-white" />
            </div>
            <p className="text-2xl sm:text-3xl font-bold text-slate-800 leading-none">
              {card.value}
            </p>
            <p className="text-slate-500 text-xs sm:text-sm mt-1">{card.label}</p>
          </div>
        ))}
      </div>

      {/* Usuários recentes */}
      <div className="card">
        <div className="px-4 sm:px-5 py-3.5 border-b border-slate-100">
          <h2 className="font-bold text-slate-700">Usuários recentes</h2>
        </div>

        {/* Tabela em desktop */}
        <div className="hidden md:block overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="bg-slate-50 text-left">
                <th className="px-5 py-3 font-semibold text-slate-600">Nome</th>
                <th className="px-5 py-3 font-semibold text-slate-600">Login</th>
                <th className="px-5 py-3 font-semibold text-slate-600">Função</th>
                <th className="px-5 py-3 font-semibold text-slate-600">Cadastrado em</th>
              </tr>
            </thead>
            <tbody>
              {usuariosRecentes.map((u) => (
                <tr key={u.id} className="border-t border-slate-50 hover:bg-slate-50">
                  <td className="px-5 py-3 font-medium text-slate-800">{u.nome_completo}</td>
                  <td className="px-5 py-3 text-slate-500">{u.login}</td>
                  <td className="px-5 py-3">
                    <span className={`badge ${roleBadge[u.role] || 'bg-slate-100 text-slate-600'}`}>
                      {roleLabel[u.role] || u.role}
                    </span>
                  </td>
                  <td className="px-5 py-3 text-slate-400">
                    {new Date(u.created_at).toLocaleDateString('pt-BR')}
                  </td>
                </tr>
              ))}
              {usuariosRecentes.length === 0 && (
                <tr>
                  <td colSpan={4} className="px-5 py-8 text-center text-slate-400">
                    Nenhum usuário cadastrado
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>

        {/* Lista de cards em mobile */}
        <ul className="md:hidden divide-y divide-slate-100">
          {usuariosRecentes.length === 0 && (
            <li className="px-4 py-6 text-center text-slate-400 text-sm">
              Nenhum usuário cadastrado
            </li>
          )}
          {usuariosRecentes.map((u) => (
            <li key={u.id} className="px-4 py-3.5">
              <div className="flex items-center justify-between gap-3">
                <div className="min-w-0">
                  <p className="font-semibold text-slate-800 text-sm truncate">{u.nome_completo}</p>
                  <p className="text-xs text-slate-500 truncate">@{u.login}</p>
                </div>
                <span
                  className={`badge ${
                    roleBadge[u.role] || 'bg-slate-100 text-slate-600'
                  } flex-shrink-0`}
                >
                  {roleLabel[u.role] || u.role}
                </span>
              </div>
              <p className="text-[11px] text-slate-400 mt-1">
                Cadastrado em {new Date(u.created_at).toLocaleDateString('pt-BR')}
              </p>
            </li>
          ))}
        </ul>
      </div>
    </div>
  )
}
