'use client'

import { useState, useRef } from 'react'
import Link from 'next/link'
import { useRouter } from 'next/navigation'
import {
  Church,
  LogOut,
  Settings,
  Users,
  ChevronDown,
  LogIn,
  Camera,
  Loader2,
  Trash2,
} from 'lucide-react'
import type { JWTPayload } from '@/types'

interface HomeHeaderProps {
  session: JWTPayload | null
  appName: string
  logoUrl?: string | null
  nomeIgreja?: string | null
  exibirNome?: boolean
  userFotoUrl?: string | null
}

export default function HomeHeader({
  session,
  appName,
  logoUrl,
  nomeIgreja,
  exibirNome = true,
  userFotoUrl,
}: HomeHeaderProps) {
  const [open, setOpen] = useState(false)
  const [fotoUrl, setFotoUrl] = useState<string | null>(userFotoUrl || null)
  const [uploadingFoto, setUploadingFoto] = useState(false)
  const [erroFoto, setErroFoto] = useState('')
  const fotoInputRef = useRef<HTMLInputElement>(null)
  const router = useRouter()

  const handleLogout = async () => {
    await fetch('/api/auth/logout', { method: 'POST' })
    setOpen(false)
    router.push('/')
    router.refresh()
  }

  const trocarFoto = async (file: File | null | undefined) => {
    if (!file) return
    if (!file.type.startsWith('image/')) {
      setErroFoto('Selecione uma imagem')
      return
    }
    if (file.size > 8 * 1024 * 1024) {
      setErroFoto('Imagem maior que 8MB')
      return
    }
    setErroFoto('')
    setUploadingFoto(true)
    try {
      const fd = new FormData()
      fd.append('file', file)
      const up = await fetch('/api/upload', { method: 'POST', body: fd })
      const upData = await up.json()
      if (!up.ok || !upData.url) {
        setErroFoto(upData.error || 'Erro no upload')
        return
      }
      const res = await fetch('/api/users/me', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ foto_url: upData.url }),
      })
      if (!res.ok) {
        setErroFoto('Erro ao salvar foto')
        return
      }
      setFotoUrl(upData.url)
      router.refresh()
    } catch {
      setErroFoto('Erro de conexão')
    } finally {
      setUploadingFoto(false)
    }
  }

  const removerFoto = async () => {
    setUploadingFoto(true)
    try {
      const res = await fetch('/api/users/me', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ foto_url: null }),
      })
      if (res.ok) {
        setFotoUrl(null)
        router.refresh()
      }
    } finally {
      setUploadingFoto(false)
    }
  }

  const nomeExibido = nomeIgreja || appName

  return (
    <header className="bg-app-header border-b border-app-border sticky top-0 z-40 shadow-sm safe-pt">
      <div className="px-4">
        <div className="flex items-center justify-between h-16">
          <Link href="/" className="flex items-center gap-2.5 min-w-0">
            {logoUrl ? (
              <div className="relative w-11 h-11 flex-shrink-0 rounded-xl overflow-hidden bg-white">
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img
                  src={logoUrl}
                  alt={nomeExibido}
                  className="w-full h-full object-contain p-0.5"
                />
              </div>
            ) : (
              <div className="relative w-10 h-10 flex-shrink-0 rounded-full bg-primary-50 overflow-hidden flex items-center justify-center">
                <Church className="w-5 h-5 text-primary-700" aria-hidden />
              </div>
            )}
            {exibirNome && nomeExibido && (
              <span className="font-bold text-app-header-text text-base truncate">
                {nomeExibido}
              </span>
            )}
          </Link>

          {session ? (
            <div className="relative">
              <input
                ref={fotoInputRef}
                type="file"
                accept="image/jpeg,image/png,image/webp,image/gif"
                className="hidden"
                onChange={(e) => {
                  const f = e.target.files?.[0]
                  trocarFoto(f)
                  e.target.value = ''
                }}
              />
              <button
                onClick={() => setOpen(!open)}
                className="flex items-center gap-2 bg-slate-100 hover:bg-slate-200 active:scale-95 text-slate-700 px-2 py-1.5 rounded-full text-sm font-medium transition-all"
                aria-haspopup="menu"
                aria-expanded={open}
              >
                <div className="relative w-8 h-8 rounded-full overflow-hidden flex items-center justify-center bg-primary-700 text-white text-xs font-bold ring-2 ring-white">
                  {fotoUrl ? (
                    /* eslint-disable-next-line @next/next/no-img-element */
                    <img
                      src={fotoUrl}
                      alt={session.nome || 'Foto'}
                      className="w-full h-full object-cover"
                    />
                  ) : (
                    <span>{session.nome?.charAt(0).toUpperCase()}</span>
                  )}
                  {uploadingFoto && (
                    <span className="absolute inset-0 bg-black/50 flex items-center justify-center">
                      <Loader2 className="w-4 h-4 text-white animate-spin" />
                    </span>
                  )}
                </div>
                <ChevronDown className="w-4 h-4" />
              </button>

              {open && (
                <>
                  <div className="fixed inset-0 z-10" onClick={() => setOpen(false)} />
                  <div className="absolute right-0 mt-2 w-64 bg-white rounded-xl shadow-lg border border-slate-100 z-20 overflow-hidden" role="menu">
                    <div className="px-4 py-3 border-b border-slate-100 flex items-center gap-3">
                      <div className="relative w-12 h-12 rounded-full overflow-hidden bg-primary-700 text-white flex items-center justify-center font-bold flex-shrink-0">
                        {fotoUrl ? (
                          /* eslint-disable-next-line @next/next/no-img-element */
                          <img
                            src={fotoUrl}
                            alt=""
                            className="w-full h-full object-cover"
                          />
                        ) : (
                          <span>{session.nome?.charAt(0).toUpperCase()}</span>
                        )}
                      </div>
                      <div className="min-w-0">
                        <p className="text-[11px] text-slate-400 leading-tight">Logado como</p>
                        <p className="text-sm font-semibold text-slate-700 truncate">
                          {session.nome}
                        </p>
                      </div>
                    </div>
                    {/* Botões de foto */}
                    <button
                      onClick={() => {
                        setOpen(false)
                        fotoInputRef.current?.click()
                      }}
                      disabled={uploadingFoto}
                      className={`w-full flex items-center gap-2 px-4 py-3 text-sm text-slate-700 hover:bg-slate-50 disabled:opacity-50 ${
                        fotoUrl ? '' : 'border-b border-slate-100'
                      }`}
                    >
                      <Camera className="w-4 h-4" />
                      {fotoUrl ? 'Trocar foto de perfil' : 'Adicionar foto de perfil'}
                    </button>
                    {fotoUrl && (
                      <button
                        onClick={() => {
                          setOpen(false)
                          removerFoto()
                        }}
                        disabled={uploadingFoto}
                        className="w-full flex items-center gap-2 px-4 py-3 text-sm text-slate-500 hover:bg-slate-50 border-b border-slate-100 disabled:opacity-50"
                      >
                        <Trash2 className="w-4 h-4" /> Remover foto
                      </button>
                    )}
                    {erroFoto && (
                      <p className="px-4 py-2 text-xs text-red-600 bg-red-50 border-b border-slate-100">
                        {erroFoto}
                      </p>
                    )}
                    {session.role === 'admin_master' && (
                      <Link
                        href="/painel"
                        className="flex items-center gap-2 px-4 py-3 text-sm text-slate-700 hover:bg-slate-50"
                        onClick={() => setOpen(false)}
                      >
                        <Settings className="w-4 h-4" /> Painel Admin
                      </Link>
                    )}
                    {(session.role === 'lider' || session.role === 'admin_master') && (
                      <Link
                        href="/lider"
                        className="flex items-center gap-2 px-4 py-3 text-sm text-slate-700 hover:bg-slate-50"
                        onClick={() => setOpen(false)}
                      >
                        <Users className="w-4 h-4" /> Área do Líder
                      </Link>
                    )}
                    <Link
                      href="/pgms"
                      className="flex items-center gap-2 px-4 py-3 text-sm text-slate-700 hover:bg-slate-50"
                      onClick={() => setOpen(false)}
                    >
                      <Users className="w-4 h-4" /> PGMs
                    </Link>
                    <button
                      onClick={handleLogout}
                      className="w-full flex items-center gap-2 px-4 py-3 text-sm text-red-600 hover:bg-red-50 border-t border-slate-100"
                    >
                      <LogOut className="w-4 h-4" /> Sair
                    </button>
                  </div>
                </>
              )}
            </div>
          ) : (
            <Link
              href="/login"
              className="inline-flex items-center gap-1.5 bg-primary-700 hover:bg-primary-800 active:scale-95 text-white text-sm font-semibold px-4 py-2 rounded-full transition-all"
            >
              <LogIn className="w-4 h-4" />
              Entrar
            </Link>
          )}
        </div>
      </div>
    </header>
  )
}
