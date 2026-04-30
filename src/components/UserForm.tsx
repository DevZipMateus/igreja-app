'use client'

import { useState } from 'react'
import { Info } from 'lucide-react'
import type { User, UserRole } from '@/types'

interface UserFormProps {
  user?: Partial<User>
  onSubmit: (data: Partial<User>) => Promise<void>
  onCancel: () => void
  loading?: boolean
}

const rolesLabels: Record<UserRole, string> = {
  admin_master: 'Administrador Master',
  lider: 'Líder',
  membro: 'Membro',
}

export default function UserForm({ user, onSubmit, onCancel, loading }: UserFormProps) {
  const [form, setForm] = useState({
    nome_completo: user?.nome_completo || '',
    telefone: user?.telefone || '',
    login: user?.login || '',
    role: user?.role || ('membro' as UserRole),
  })

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
    setForm((prev) => ({ ...prev, [e.target.name]: e.target.value }))
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    await onSubmit(form)
  }

  const isEditing = !!user?.id

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      {!isEditing && (
        <div className="flex items-start gap-2 bg-blue-50 text-blue-700 rounded-lg p-3 text-sm">
          <Info className="w-4 h-4 mt-0.5 flex-shrink-0" />
          <span>
            A senha padrão do novo usuário será <strong>Igreja2026</strong>. Ele será solicitado a trocar no primeiro acesso.
          </span>
        </div>
      )}

      <div>
        <label className="block text-sm font-medium text-slate-700 mb-1" htmlFor="nome_completo">
          Nome completo *
        </label>
        <input
          id="nome_completo"
          name="nome_completo"
          type="text"
          value={form.nome_completo}
          onChange={handleChange}
          required
          className="input-field"
          placeholder="Ex: João da Silva"
        />
      </div>

      <div>
        <label className="block text-sm font-medium text-slate-700 mb-1" htmlFor="telefone">
          Telefone
        </label>
        <input
          id="telefone"
          name="telefone"
          type="tel"
          value={form.telefone}
          onChange={handleChange}
          className="input-field"
          placeholder="(11) 99999-0000"
        />
      </div>

      <div>
        <label className="block text-sm font-medium text-slate-700 mb-1" htmlFor="login">
          Login *
        </label>
        <input
          id="login"
          name="login"
          type="text"
          value={form.login}
          onChange={handleChange}
          required
          className="input-field"
          placeholder="Ex: joao.silva"
          disabled={isEditing}
        />
        {isEditing && (
          <p className="text-xs text-slate-400 mt-1">O login não pode ser alterado</p>
        )}
      </div>

      <div>
        <label className="block text-sm font-medium text-slate-700 mb-1" htmlFor="role">
          Função *
        </label>
        <select
          id="role"
          name="role"
          value={form.role}
          onChange={handleChange}
          required
          className="input-field"
        >
          {(Object.keys(rolesLabels) as UserRole[]).map((r) => (
            <option key={r} value={r}>
              {rolesLabels[r]}
            </option>
          ))}
        </select>
      </div>

      <div className="flex gap-3 pt-2">
        <button type="button" onClick={onCancel} className="btn-secondary flex-1">
          Cancelar
        </button>
        <button type="submit" className="btn-primary flex-1" disabled={loading}>
          {loading ? 'Salvando...' : isEditing ? 'Salvar alterações' : 'Criar usuário'}
        </button>
      </div>
    </form>
  )
}
