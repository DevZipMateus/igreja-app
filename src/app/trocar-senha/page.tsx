'use client'

import { useState } from 'react'
import { useRouter } from 'next/navigation'
import { KeyRound, Eye, EyeOff, CheckCircle } from 'lucide-react'

export default function TrocarSenhaPage() {
  const router = useRouter()
  const [form, setForm] = useState({ nova_senha: '', confirmar_senha: '' })
  const [showNova, setShowNova] = useState(false)
  const [showConfirmar, setShowConfirmar] = useState(false)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState(false)

  const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    setForm((prev) => ({ ...prev, [e.target.name]: e.target.value }))
    setError('')
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()

    if (form.nova_senha.length < 6) {
      setError('A senha deve ter no mínimo 6 caracteres')
      return
    }
    if (form.nova_senha !== form.confirmar_senha) {
      setError('As senhas não coincidem')
      return
    }

    setLoading(true)
    setError('')

    try {
      const res = await fetch('/api/auth/trocar-senha', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(form),
      })
      const data = await res.json()

      if (!res.ok) {
        setError(data.error || 'Erro ao trocar senha')
        return
      }

      setSuccess(true)
      setTimeout(() => {
        router.push('/')
        router.refresh()
      }, 2000)
    } catch {
      setError('Erro de conexão. Tente novamente.')
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="min-h-screen bg-gradient-to-br from-primary-900 via-primary-800 to-primary-700 flex items-center justify-center p-4">
      <div className="w-full max-w-sm">
        <div className="text-center mb-8">
          <div className="inline-flex items-center justify-center w-16 h-16 bg-white/10 rounded-2xl mb-4">
            <KeyRound className="w-8 h-8 text-white" />
          </div>
          <h1 className="text-2xl font-bold text-white">Trocar Senha</h1>
          <p className="text-primary-200 text-sm mt-1">
            Por segurança, defina sua senha pessoal
          </p>
        </div>

        <div className="bg-white rounded-2xl shadow-2xl p-6">
          {success ? (
            <div className="text-center py-4">
              <CheckCircle className="w-12 h-12 text-green-500 mx-auto mb-3" />
              <p className="text-slate-700 font-semibold">Senha alterada com sucesso!</p>
              <p className="text-slate-400 text-sm mt-1">Redirecionando...</p>
            </div>
          ) : (
            <form onSubmit={handleSubmit} className="space-y-4">
              <div className="bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 text-sm text-amber-700 mb-2">
                Este é seu primeiro acesso. Crie uma senha pessoal para continuar.
              </div>

              <div>
                <label className="block text-sm font-medium text-slate-700 mb-1" htmlFor="nova_senha">
                  Nova senha *
                </label>
                <div className="relative">
                  <input
                    id="nova_senha"
                    name="nova_senha"
                    type={showNova ? 'text' : 'password'}
                    value={form.nova_senha}
                    onChange={handleChange}
                    required
                    minLength={6}
                    className="input-field pr-10"
                    placeholder="Mínimo 6 caracteres"
                  />
                  <button
                    type="button"
                    onClick={() => setShowNova(!showNova)}
                    className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                  >
                    {showNova ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                  </button>
                </div>
              </div>

              <div>
                <label className="block text-sm font-medium text-slate-700 mb-1" htmlFor="confirmar_senha">
                  Confirmar nova senha *
                </label>
                <div className="relative">
                  <input
                    id="confirmar_senha"
                    name="confirmar_senha"
                    type={showConfirmar ? 'text' : 'password'}
                    value={form.confirmar_senha}
                    onChange={handleChange}
                    required
                    className="input-field pr-10"
                    placeholder="Repita a senha"
                  />
                  <button
                    type="button"
                    onClick={() => setShowConfirmar(!showConfirmar)}
                    className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                  >
                    {showConfirmar ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                  </button>
                </div>
              </div>

              {error && (
                <div className="bg-red-50 border border-red-200 rounded-lg px-3 py-2 text-sm text-red-600">
                  {error}
                </div>
              )}

              <button type="submit" disabled={loading} className="btn-primary w-full">
                {loading ? 'Salvando...' : 'Definir nova senha'}
              </button>
            </form>
          )}
        </div>
      </div>
    </div>
  )
}
