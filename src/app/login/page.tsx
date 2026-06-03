'use client'

import { useState } from 'react'
import { useRouter } from 'next/navigation'
import Link from 'next/link'
import { Church, Eye, EyeOff, LogIn, MessageCircle } from 'lucide-react'

export default function LoginPage() {
  const router = useRouter()
  const [form, setForm] = useState({ login: '', senha: '' })
  const [showSenha, setShowSenha] = useState(false)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')

  const appName = process.env.NEXT_PUBLIC_APP_NAME || 'Sistema Igreja'

  const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    setForm((prev) => ({ ...prev, [e.target.name]: e.target.value }))
    setError('')
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setLoading(true)
    setError('')

    try {
      const res = await fetch('/api/auth/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(form),
      })

      const data = await res.json()

      if (!res.ok) {
        setError(data.error || 'Erro ao fazer login')
        return
      }

      if (data.primeiro_acesso) {
        router.push('/trocar-senha')
        return
      }

      // Após login, todos os perfis (membro, líder, admin) vão para a home.
      // O líder/admin acessa sua área pelo menu do usuário no header.
      router.push('/')
      router.refresh()
    } catch {
      setError('Erro de conexão. Tente novamente.')
    } finally {
      setLoading(false)
    }
  }

  return (
    <div 
      className="min-h-screen flex items-center justify-center p-4 bg-cover bg-center"
      style={{ 
        backgroundImage: 'var(--app-login-bg)', 
        backgroundColor: 'var(--app-login-bg-color)' 
      }}
    >
      <div className="w-full max-w-sm">
        {/* Logo */}
        <div className="text-center mb-8">
          <div className="inline-flex items-center justify-center w-16 h-16 bg-white/10 rounded-2xl mb-4">
            <Church className="w-8 h-8 text-white" />
          </div>
          <h1 className="text-2xl font-bold text-white">{appName}</h1>
          <p className="text-primary-200 text-sm mt-1">Faça login para continuar</p>
        </div>

        {/* Card do formulário */}
        <div className="bg-white rounded-2xl shadow-2xl p-6">
          <form onSubmit={handleSubmit} className="space-y-4">
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1" htmlFor="login">
                Login
              </label>
              <input
                id="login"
                name="login"
                type="text"
                value={form.login}
                onChange={handleChange}
                required
                autoComplete="username"
                className="input-field"
                placeholder="Seu login"
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1" htmlFor="senha">
                Senha
              </label>
              <div className="relative">
                <input
                  id="senha"
                  name="senha"
                  type={showSenha ? 'text' : 'password'}
                  value={form.senha}
                  onChange={handleChange}
                  required
                  autoComplete="current-password"
                  className="input-field pr-10"
                  placeholder="Sua senha"
                />
                <button
                  type="button"
                  onClick={() => setShowSenha(!showSenha)}
                  className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                >
                  {showSenha ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                </button>
              </div>
            </div>

            {error && (
              <div className="bg-red-50 border border-red-200 rounded-lg px-3 py-2 text-sm text-red-600">
                {error}
              </div>
            )}

            <button
              type="submit"
              disabled={loading}
              className="btn-primary w-full"
            >
              {loading ? (
                <span className="flex items-center gap-2">
                  <svg className="animate-spin w-4 h-4" viewBox="0 0 24 24" fill="none">
                    <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                    <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                  </svg>
                  Entrando...
                </span>
              ) : (
                <>
                  <LogIn className="w-4 h-4" />
                  Entrar
                </>
              )}
            </button>
          </form>
        </div>

        <a
          href="https://wa.me/555597046505?text=Ol%C3%A1%2C%20gostaria%20de%20solicitar%20um%20login%20de%20membro%20do%20app%20da%20igreja."
          target="_blank"
          rel="noopener"
          className="mt-4 flex items-center justify-center gap-2 bg-emerald-500 hover:bg-emerald-600 active:bg-emerald-700 text-white font-semibold rounded-xl py-3 px-4 shadow-lg transition-colors"
        >
          <MessageCircle className="w-5 h-5" />
          <span className="text-sm">Não tem login? Solicite no WhatsApp</span>
        </a>

        <div className="text-center mt-4">
          <Link href="/" className="text-primary-200 hover:text-white text-sm transition-colors">
            &larr; Voltar para home
          </Link>
        </div>
      </div>
    </div>
  )
}
