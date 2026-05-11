'use client'

import { useState, useEffect, useCallback } from 'react'
import { Plus, Pencil, Trash2, Shield, X, Check, Eye, EyeOff, Copy, Search } from 'lucide-react'
import Modal from '@/components/Modal'
import UserForm from '@/components/UserForm'
import type { User, UserRole, Ministerio } from '@/types'

const roleLabel: Record<UserRole, string> = {
  admin_master: 'Admin',
  lider: 'Líder',
  membro: 'Membro',
}

const roleBadge: Record<UserRole, string> = {
  admin_master: 'bg-purple-100 text-purple-700',
  lider: 'bg-blue-100 text-blue-700',
  membro: 'bg-slate-100 text-slate-600',
}

export default function UsuariosPage() {
  const [users, setUsers] = useState<User[]>([])
  const [ministerios, setMinisterios] = useState<Ministerio[]>([])
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [modalOpen, setModalOpen] = useState(false)
  const [editingUser, setEditingUser] = useState<User | null>(null)
  const [deleteConfirm, setDeleteConfirm] = useState<string | null>(null)
  const [minModal, setMinModal] = useState<string | null>(null)
  const [userMins, setUserMins] = useState<string[]>([])
  const [error, setError] = useState('')
  const [revealed, setRevealed] = useState<Set<string>>(new Set())
  const [copied, setCopied] = useState<string | null>(null)
  const [search, setSearch] = useState('')
  const [roleFilter, setRoleFilter] = useState<'todos' | UserRole>('todos')

  const filteredUsers = users.filter((u) => {
    if (roleFilter !== 'todos' && u.role !== roleFilter) return false
    const q = search.trim().toLowerCase()
    if (!q) return true
    return (
      u.nome_completo.toLowerCase().includes(q) ||
      u.login.toLowerCase().includes(q) ||
      (u.telefone || '').toLowerCase().includes(q)
    )
  })

  const toggleReveal = (id: string) => {
    setRevealed((prev) => {
      const next = new Set(prev)
      if (next.has(id)) next.delete(id)
      else next.add(id)
      return next
    })
  }

  const copyPwd = async (id: string, senha: string | null | undefined) => {
    if (!senha) return
    try {
      await navigator.clipboard.writeText(senha)
      setCopied(id)
      setTimeout(() => setCopied(null), 1500)
    } catch {}
  }

  const fetchUsers = useCallback(async () => {
    const res = await fetch('/api/users')
    const data = await res.json()
    setUsers(data.users || [])
    setLoading(false)
  }, [])

  const fetchMinisterios = useCallback(async () => {
    const res = await fetch('/api/ministerios')
    const data = await res.json()
    setMinisterios(data.ministerios || [])
  }, [])

  useEffect(() => {
    fetchUsers()
    fetchMinisterios()
  }, [fetchUsers, fetchMinisterios])

  const handleCreate = async (data: Partial<User>) => {
    setSaving(true)
    setError('')
    try {
      const res = await fetch('/api/users', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data),
      })
      const json = await res.json()
      if (!res.ok) { setError(json.error); return }
      await fetchUsers()
      setModalOpen(false)
    } finally {
      setSaving(false)
    }
  }

  const handleEdit = async (data: Partial<User>) => {
    if (!editingUser) return
    setSaving(true)
    setError('')
    try {
      const res = await fetch(`/api/users/${editingUser.id}`, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data),
      })
      const json = await res.json()
      if (!res.ok) { setError(json.error); return }
      await fetchUsers()
      setEditingUser(null)
      setModalOpen(false)
    } finally {
      setSaving(false)
    }
  }

  const handleDelete = async (id: string) => {
    try {
      const res = await fetch(`/api/users/${id}`, { method: 'DELETE' })
      if (res.ok) {
        await fetchUsers()
        setDeleteConfirm(null)
      }
    } catch {}
  }

  const openMinModal = async (userId: string) => {
    setMinModal(userId)
    const res = await fetch(`/api/users/${userId}/ministerios`)
    const data = await res.json()
    setUserMins((data.ministerios || []).map((m: { ministerio_id: string }) => m.ministerio_id))
  }

  const saveMinisterios = async (userId: string) => {
    // Busca atuais
    const res = await fetch(`/api/users/${userId}/ministerios`)
    const data = await res.json()
    const atuais: string[] = (data.ministerios || []).map((m: { ministerio_id: string }) => m.ministerio_id)

    // Remove os que saíram
    for (const id of atuais) {
      if (!userMins.includes(id)) {
        await fetch(`/api/users/${userId}/ministerios?ministerio_id=${id}`, { method: 'DELETE' })
      }
    }
    // Adiciona os novos
    for (const id of userMins) {
      if (!atuais.includes(id)) {
        await fetch(`/api/users/${userId}/ministerios`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ ministerio_id: id }),
        })
      }
    }
    setMinModal(null)
  }

  return (
    <div className="p-4 sm:p-6 max-w-5xl mx-auto">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5 sm:mb-6">
        <div>
          <h1 className="section-title">Usuários</h1>
          <p className="text-slate-500 text-sm">Gerencie todos os usuários do sistema</p>
        </div>
        <button
          onClick={() => { setEditingUser(null); setError(''); setModalOpen(true) }}
          className="btn-primary w-full sm:w-auto"
        >
          <Plus className="w-4 h-4" />
          Novo Usuário
        </button>
      </div>

      {/* Barra de busca + filtro */}
      <div className="mb-4 flex flex-col sm:flex-row gap-2">
        <div className="relative flex-1">
          <Search className="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" />
          <input
            type="search"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Buscar por nome, login ou telefone..."
            className="input-field pl-10 pr-9"
            aria-label="Buscar usuários"
          />
          {search && (
            <button
              type="button"
              onClick={() => setSearch('')}
              className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5"
              aria-label="Limpar busca"
            >
              <X className="w-4 h-4" />
            </button>
          )}
        </div>
        <select
          value={roleFilter}
          onChange={(e) => setRoleFilter(e.target.value as 'todos' | UserRole)}
          className="input-field sm:w-44"
          aria-label="Filtrar por função"
        >
          <option value="todos">Todas as funções</option>
          <option value="admin_master">Admin master</option>
          <option value="lider">Líder</option>
          <option value="membro">Membro</option>
        </select>
      </div>

      {!loading && (search || roleFilter !== 'todos') && (
        <p className="text-xs text-slate-500 mb-3">
          {filteredUsers.length} de {users.length}{' '}
          {users.length === 1 ? 'usuário' : 'usuários'}
        </p>
      )}

      {loading ? (
        <div className="text-center py-12 text-slate-400">Carregando...</div>
      ) : (
        <>
          {/* Tabela em desktop */}
          <div className="hidden md:block card overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="bg-slate-50 text-left">
                  <th className="px-5 py-3 font-semibold text-slate-600">Nome</th>
                  <th className="px-5 py-3 font-semibold text-slate-600">Login</th>
                  <th className="px-5 py-3 font-semibold text-slate-600">Senha</th>
                  <th className="px-5 py-3 font-semibold text-slate-600">Telefone</th>
                  <th className="px-5 py-3 font-semibold text-slate-600">Função</th>
                  <th className="px-5 py-3 font-semibold text-slate-600">1º Acesso</th>
                  <th className="px-5 py-3 font-semibold text-slate-600">Ações</th>
                </tr>
              </thead>
              <tbody>
                {filteredUsers.map((user) => (
                  <tr key={user.id} className="border-t border-slate-50 hover:bg-slate-50">
                    <td className="px-5 py-3 font-medium text-slate-800">
                      <div className="flex items-center gap-3">
                        <div
                          className={`w-10 h-10 rounded-full overflow-hidden flex items-center justify-center font-bold text-white text-sm flex-shrink-0 ${
                            roleBadge[user.role] === 'bg-purple-100 text-purple-700'
                              ? 'bg-purple-500'
                              : roleBadge[user.role] === 'bg-blue-100 text-blue-700'
                              ? 'bg-blue-500'
                              : 'bg-slate-400'
                          }`}
                        >
                          {user.foto_url ? (
                            /* eslint-disable-next-line @next/next/no-img-element */
                            <img
                              src={user.foto_url}
                              alt={user.nome_completo}
                              className="w-full h-full object-cover"
                            />
                          ) : (
                            <span>{user.nome_completo.charAt(0).toUpperCase()}</span>
                          )}
                        </div>
                        <span className="truncate">{user.nome_completo}</span>
                      </div>
                    </td>
                    <td className="px-5 py-3 text-slate-500">{user.login}</td>
                    <td className="px-5 py-3 text-slate-500">
                      {user.senha_visivel ? (
                        <div className="flex items-center gap-2">
                          <code className="font-mono text-xs bg-slate-100 px-2 py-1 rounded">
                            {revealed.has(user.id) ? user.senha_visivel : '••••••••'}
                          </code>
                          <button
                            onClick={() => toggleReveal(user.id)}
                            className="text-slate-400 hover:text-slate-700"
                            aria-label="Mostrar/ocultar"
                          >
                            {revealed.has(user.id) ? (
                              <EyeOff className="w-4 h-4" />
                            ) : (
                              <Eye className="w-4 h-4" />
                            )}
                          </button>
                          <button
                            onClick={() => copyPwd(user.id, user.senha_visivel)}
                            className={`${
                              copied === user.id ? 'text-green-600' : 'text-slate-400'
                            } hover:text-primary-600`}
                            aria-label="Copiar"
                          >
                            {copied === user.id ? (
                              <Check className="w-4 h-4" />
                            ) : (
                              <Copy className="w-4 h-4" />
                            )}
                          </button>
                        </div>
                      ) : (
                        <span className="text-xs text-slate-400 italic">não definida</span>
                      )}
                    </td>
                    <td className="px-5 py-3 text-slate-500">{user.telefone || '-'}</td>
                    <td className="px-5 py-3">
                      <span className={`badge ${roleBadge[user.role]}`}>{roleLabel[user.role]}</span>
                    </td>
                    <td className="px-5 py-3">
                      {user.primeiro_acesso ? (
                        <span className="badge bg-amber-100 text-amber-700">Pendente</span>
                      ) : (
                        <span className="badge bg-green-100 text-green-700">OK</span>
                      )}
                    </td>
                    <td className="px-5 py-3">
                      <div className="flex items-center gap-2">
                        <button
                          onClick={() => { setEditingUser(user); setError(''); setModalOpen(true) }}
                          className="p-1.5 rounded text-slate-400 hover:text-primary-600 hover:bg-primary-50"
                          title="Editar"
                        >
                          <Pencil className="w-4 h-4" />
                        </button>
                        {user.role === 'lider' && (
                          <button
                            onClick={() => openMinModal(user.id)}
                            className="p-1.5 rounded text-slate-400 hover:text-indigo-600 hover:bg-indigo-50"
                            title="Ministérios"
                          >
                            <Shield className="w-4 h-4" />
                          </button>
                        )}
                        {deleteConfirm === user.id ? (
                          <div className="flex items-center gap-1">
                            <button
                              onClick={() => handleDelete(user.id)}
                              className="p-1.5 rounded text-red-600 hover:bg-red-50"
                              title="Confirmar exclusão"
                            >
                              <Check className="w-4 h-4" />
                            </button>
                            <button
                              onClick={() => setDeleteConfirm(null)}
                              className="p-1.5 rounded text-slate-400 hover:bg-slate-100"
                              title="Cancelar"
                            >
                              <X className="w-4 h-4" />
                            </button>
                          </div>
                        ) : (
                          <button
                            onClick={() => setDeleteConfirm(user.id)}
                            className="p-1.5 rounded text-slate-400 hover:text-red-600 hover:bg-red-50"
                            title="Excluir"
                          >
                            <Trash2 className="w-4 h-4" />
                          </button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
                {filteredUsers.length === 0 && (
                  <tr>
                    <td colSpan={7} className="px-5 py-8 text-center text-slate-400">
                      {users.length === 0
                        ? 'Nenhum usuário cadastrado'
                        : 'Nenhum usuário encontrado para essa busca'}
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>

          {/* Cards em mobile */}
          <div className="md:hidden space-y-3">
            {filteredUsers.length === 0 && (
              <div className="card p-6 text-center text-slate-400 text-sm">
                {users.length === 0
                  ? 'Nenhum usuário cadastrado'
                  : 'Nenhum usuário encontrado para essa busca'}
              </div>
            )}
            {filteredUsers.map((user) => (
              <div key={user.id} className="card p-4">
                <div className="flex items-start gap-3">
                  <div
                    className={`w-12 h-12 rounded-full overflow-hidden flex items-center justify-center font-bold text-white flex-shrink-0 ${
                      user.role === 'admin_master'
                        ? 'bg-purple-500'
                        : user.role === 'lider'
                        ? 'bg-blue-500'
                        : 'bg-slate-400'
                    }`}
                  >
                    {user.foto_url ? (
                      /* eslint-disable-next-line @next/next/no-img-element */
                      <img
                        src={user.foto_url}
                        alt={user.nome_completo}
                        className="w-full h-full object-cover"
                      />
                    ) : (
                      <span>{user.nome_completo.charAt(0).toUpperCase()}</span>
                    )}
                  </div>
                  <div className="min-w-0 flex-1">
                    <div className="flex items-center gap-2 flex-wrap mb-1">
                      <h3 className="font-bold text-slate-800 text-sm truncate">
                        {user.nome_completo}
                      </h3>
                      <span className={`badge ${roleBadge[user.role]}`}>
                        {roleLabel[user.role]}
                      </span>
                    </div>
                    <p className="text-xs text-slate-500 truncate">@{user.login}</p>
                    {user.telefone && (
                      <p className="text-xs text-slate-500 truncate mt-0.5">{user.telefone}</p>
                    )}
                    {user.senha_visivel && (
                      <div className="flex items-center gap-1.5 mt-1.5">
                        <code className="font-mono text-[11px] bg-slate-100 px-2 py-0.5 rounded">
                          {revealed.has(user.id) ? user.senha_visivel : '••••••••'}
                        </code>
                        <button
                          onClick={() => toggleReveal(user.id)}
                          className="text-slate-400 active:text-slate-700 p-0.5"
                          aria-label="Mostrar/ocultar senha"
                        >
                          {revealed.has(user.id) ? (
                            <EyeOff className="w-3.5 h-3.5" />
                          ) : (
                            <Eye className="w-3.5 h-3.5" />
                          )}
                        </button>
                        <button
                          onClick={() => copyPwd(user.id, user.senha_visivel)}
                          className={`p-0.5 ${
                            copied === user.id ? 'text-green-600' : 'text-slate-400'
                          } active:text-primary-700`}
                          aria-label="Copiar senha"
                        >
                          {copied === user.id ? (
                            <Check className="w-3.5 h-3.5" />
                          ) : (
                            <Copy className="w-3.5 h-3.5" />
                          )}
                        </button>
                      </div>
                    )}
                    <div className="mt-2">
                      {user.primeiro_acesso ? (
                        <span className="badge bg-amber-100 text-amber-700">
                          Trocar senha pendente
                        </span>
                      ) : (
                        <span className="badge bg-green-100 text-green-700">Ativo</span>
                      )}
                    </div>
                  </div>
                </div>
                <div className="flex items-center gap-2 mt-3 pt-3 border-t border-slate-100">
                  <button
                    onClick={() => { setEditingUser(user); setError(''); setModalOpen(true) }}
                    className="flex-1 flex items-center justify-center gap-1.5 py-2 rounded-lg text-primary-700 hover:bg-primary-50 active:bg-primary-100 text-sm font-medium"
                  >
                    <Pencil className="w-4 h-4" /> Editar
                  </button>
                  {user.role === 'lider' && (
                    <button
                      onClick={() => openMinModal(user.id)}
                      className="flex-1 flex items-center justify-center gap-1.5 py-2 rounded-lg text-indigo-700 hover:bg-indigo-50 active:bg-indigo-100 text-sm font-medium"
                    >
                      <Shield className="w-4 h-4" /> Minist.
                    </button>
                  )}
                  {deleteConfirm === user.id ? (
                    <div className="flex gap-1">
                      <button
                        onClick={() => handleDelete(user.id)}
                        className="btn-icon text-white bg-red-600 hover:bg-red-700"
                        aria-label="Confirmar exclusão"
                      >
                        <Check className="w-4 h-4" />
                      </button>
                      <button
                        onClick={() => setDeleteConfirm(null)}
                        className="btn-icon text-slate-500 bg-slate-100 hover:bg-slate-200"
                        aria-label="Cancelar"
                      >
                        <X className="w-4 h-4" />
                      </button>
                    </div>
                  ) : (
                    <button
                      onClick={() => setDeleteConfirm(user.id)}
                      className="btn-icon text-red-600 hover:bg-red-50"
                      aria-label="Excluir usuário"
                    >
                      <Trash2 className="w-4 h-4" />
                    </button>
                  )}
                </div>
              </div>
            ))}
          </div>
        </>
      )}

      {/* Modal criar/editar usuário */}
      <Modal
        isOpen={modalOpen}
        onClose={() => { setModalOpen(false); setEditingUser(null) }}
        title={editingUser ? 'Editar Usuário' : 'Novo Usuário'}
      >
        {error && (
          <div className="mb-4 bg-red-50 border border-red-200 rounded-lg px-3 py-2 text-sm text-red-600">
            {error}
          </div>
        )}
        <UserForm
          user={editingUser || undefined}
          onSubmit={editingUser ? handleEdit : handleCreate}
          onCancel={() => { setModalOpen(false); setEditingUser(null) }}
          loading={saving}
        />
      </Modal>

      {/* Modal ministérios do líder */}
      <Modal
        isOpen={!!minModal}
        onClose={() => setMinModal(null)}
        title="Ministérios do Líder"
      >
        <p className="text-sm text-slate-500 mb-4">
          Selecione os ministérios que este líder irá gerenciar:
        </p>
        <div className="space-y-2 mb-6">
          {ministerios.map((m) => (
            <label
              key={m.id}
              className="flex items-center gap-3 p-3 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer"
            >
              <input
                type="checkbox"
                checked={userMins.includes(m.id)}
                onChange={(e) => {
                  if (e.target.checked) {
                    setUserMins((prev) => [...prev, m.id])
                  } else {
                    setUserMins((prev) => prev.filter((id) => id !== m.id))
                  }
                }}
                className="w-4 h-4 accent-primary-700"
              />
              <span className="text-sm font-medium text-slate-700">{m.nome}</span>
            </label>
          ))}
        </div>
        <div className="flex gap-3">
          <button onClick={() => setMinModal(null)} className="btn-secondary flex-1">
            Cancelar
          </button>
          <button
            onClick={() => minModal && saveMinisterios(minModal)}
            className="btn-primary flex-1"
          >
            Salvar
          </button>
        </div>
      </Modal>
    </div>
  )
}
