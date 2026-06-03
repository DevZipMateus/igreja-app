'use client'

import { useState } from 'react'
import { Info, Eye, EyeOff, KeyRound } from 'lucide-react'
import type { User, UserRole } from '@/types'

interface UserFormProps {
  user?: Partial<User>
  onSubmit: (data: Partial<User> & { senha?: string }) => Promise<void>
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
    senha: user?.senha_visivel || '',
  })
  const [showSenha, setShowSenha] = useState(false)
  const [resetSenha, setResetSenha] = useState(false)

  const handleChange = (
    e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>
  ) => {
    setForm((prev) => ({ ...prev, [e.target.name]: e.target.value }))
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    const payload: Partial<User> & { senha?: string } = {
      nome_completo: form.nome_completo,
      telefone: form.telefone,
      login: form.login,
      role: form.role,
    }
    // No create, sempre envia senha (se vazia → backend usa Igreja2026 padrão)
    // No edit, só envia se admin alterou
    if (!isEditing) {
      payload.senha = form.senha
    } else if (resetSenha && form.senha) {
      payload.senha = form.senha
    }
    await onSubmit(payload)
  }

  const isEditing = !!user?.id

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      <div>
        <label
          className="block text-sm font-medium text-slate-700 mb-1"
          htmlFor="nome_completo"
        >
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

      {/* Senha */}
      {!isEditing ? (
        <div>
          <label className="block text-sm font-medium text-slate-700 mb-1" htmlFor="senha">
            Senha {form.senha ? '*' : '(opcional)'}
          </label>
          <div className="relative">
            <input
              id="senha"
              name="senha"
              type={showSenha ? 'text' : 'password'}
              value={form.senha}
              onChange={handleChange}
              minLength={4}
              className="input-field pr-10"
              placeholder="Mínimo 4 caracteres"
              autoComplete="new-password"
            />
            <button
              type="button"
              onClick={() => setShowSenha((v) => !v)}
              className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
              aria-label={showSenha ? 'Ocultar senha' : 'Mostrar senha'}
            >
              {showSenha ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
            </button>
          </div>
          <p className="text-xs text-slate-500 mt-1 flex items-start gap-1">
            <Info className="w-3.5 h-3.5 mt-0.5 flex-shrink-0" />
            {form.senha
              ? 'O membro poderá entrar com essa senha imediatamente.'
              : 'Se vazia, será usada a senha padrão Igreja2026 (membro deverá trocá-la no 1º acesso).'}
          </p>
        </div>
      ) : (
        <div>
          <label className="block text-sm font-medium text-slate-700 mb-1">
            <KeyRound className="w-4 h-4 inline mr-1 -mt-0.5" />
            Senha atual
          </label>
          <div className="relative">
            <input
              type={showSenha ? 'text' : 'password'}
              value={form.senha}
              onChange={(e) => setForm((p) => ({ ...p, senha: e.target.value }))}
              disabled={!resetSenha}
              minLength={4}
              className="input-field pr-20 font-mono"
              placeholder="(senha não disponível)"
            />
            <button
              type="button"
              onClick={() => setShowSenha((v) => !v)}
              className="absolute right-10 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
              aria-label="Mostrar/ocultar senha"
            >
              {showSenha ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
            </button>
          </div>

          {!resetSenha ? (
            <button
              type="button"
              onClick={() => setResetSenha(true)}
              className="text-xs text-primary-700 hover:text-primary-800 font-semibold mt-2"
            >
              Definir nova senha →
            </button>
          ) : (
            <div className="flex gap-2 mt-2">
              <p className="text-xs text-amber-600 font-medium flex-1">
                A senha será atualizada ao salvar.
              </p>
              <button
                type="button"
                onClick={() => {
                  setResetSenha(false)
                  setForm((p) => ({ ...p, senha: user?.senha_visivel || '' }))
                }}
                className="text-xs text-slate-500 hover:text-slate-700"
              >
                Cancelar
              </button>
            </div>
          )}
        </div>
      )}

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
