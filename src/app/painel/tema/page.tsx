'use client'

import { useState, useEffect, useCallback } from 'react'
import { Save, Check, RotateCcw, Palette, ImageIcon } from 'lucide-react'
import ImageUpload from '@/components/ImageUpload'
import type { TemaVisual } from '@/types'

const DEFAULT_TEMA: Omit<TemaVisual, 'id' | 'updated_at'> = {
  bg: '#F8FAFC',
  header: '#FFFFFF',
  header_text: '#1E3A8A',
  primary_color: '#1D4ED8',
  primary_text: '#FFFFFF',
  card: '#FFFFFF',
  border_color: '#E2E8F0',
  accent: '#F59E0B',
  text_color: '#1E293B',
  text_muted: '#64748B',
  logo_url: null,
  nome_igreja: null,
  exibir_nome: true,
  login_bg_url: null,
  login_bg_color: '#1E3A8A',
  section_bg_color: null,
  section_bg_url: null,
  section_text_color: '#FFFFFF',
}

type Cores = Pick<
  TemaVisual,
  | 'bg'
  | 'header'
  | 'header_text'
  | 'primary_color'
  | 'primary_text'
  | 'card'
  | 'border_color'
  | 'accent'
  | 'text_color'
  | 'text_muted'
>

const CORES_DEFAULT: Cores = {
  bg: '#F8FAFC',
  header: '#FFFFFF',
  header_text: '#1E3A8A',
  primary_color: '#1D4ED8',
  primary_text: '#FFFFFF',
  card: '#FFFFFF',
  border_color: '#E2E8F0',
  accent: '#F59E0B',
  text_color: '#1E293B',
  text_muted: '#64748B',
}

const PALETAS_PRONTAS: { nome: string; cores: Cores }[] = [
  { nome: 'Azul clássico', cores: { ...CORES_DEFAULT } },
  {
    nome: 'Verde natural',
    cores: {
      ...CORES_DEFAULT,
      header_text: '#14532D',
      primary_color: '#15803D',
    },
  },
  {
    nome: 'Roxo elegante',
    cores: {
      ...CORES_DEFAULT,
      header_text: '#581C87',
      primary_color: '#7C3AED',
    },
  },
  {
    nome: 'Vermelho vibrante',
    cores: {
      ...CORES_DEFAULT,
      header_text: '#7F1D1D',
      primary_color: '#DC2626',
    },
  },
  {
    nome: 'Modo escuro',
    cores: {
      bg: '#0F172A',
      header: '#1E293B',
      header_text: '#F1F5F9',
      primary_color: '#3B82F6',
      primary_text: '#FFFFFF',
      card: '#1E293B',
      border_color: '#334155',
      accent: '#FBBF24',
      text_color: '#F1F5F9',
      text_muted: '#94A3B8',
    },
  },
]

const CAMPOS: {
  key: keyof Cores
  label: string
  hint: string
}[] = [
  { key: 'bg', label: 'Fundo geral', hint: 'Background atrás dos cards' },
  { key: 'header', label: 'Fundo do header', hint: 'Cabeçalho fixo no topo' },
  { key: 'header_text', label: 'Texto do header', hint: 'Nome do app, ícones' },
  { key: 'primary_color', label: 'Cor primária', hint: 'Botões, destaques, hero' },
  { key: 'primary_text', label: 'Texto sobre primária', hint: 'Texto dos botões primários' },
  { key: 'card', label: 'Fundo dos cards', hint: 'Superfícies elevadas' },
  { key: 'border_color', label: 'Linhas / bordas', hint: 'Divisões entre seções' },
  { key: 'accent', label: 'Destaque', hint: 'Avisos, "hoje", dourado' },
  { key: 'text_color', label: 'Texto principal', hint: 'Cor padrão dos textos' },
  { key: 'text_muted', label: 'Texto secundário', hint: 'Subtítulos, descrições' },
]

export default function TemaPage() {
  const [form, setForm] = useState<typeof DEFAULT_TEMA>(DEFAULT_TEMA)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [uploading, setUploading] = useState(false)
  const [savedAt, setSavedAt] = useState<number | null>(null)
  const [error, setError] = useState('')

  const fetchTema = useCallback(async () => {
    try {
      const res = await fetch('/api/tema')
      const data = await res.json()
      if (data.tema) {
        const t = data.tema as TemaVisual
        setForm({
          bg: t.bg,
          header: t.header,
          header_text: t.header_text,
          primary_color: t.primary_color,
          primary_text: t.primary_text,
          card: t.card,
          border_color: t.border_color,
          accent: t.accent,
          text_color: t.text_color,
          text_muted: t.text_muted,
          logo_url: t.logo_url,
          nome_igreja: t.nome_igreja,
          exibir_nome: t.exibir_nome,
          login_bg_url: t.login_bg_url,
          login_bg_color: t.login_bg_color || '#1E3A8A',
          section_bg_color: t.section_bg_color || null,
          section_bg_url: t.section_bg_url || null,
          section_text_color: t.section_text_color || '#FFFFFF',
        })
      }
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    fetchTema()
  }, [fetchTema])

  // Aplica preview ao vivo nas variáveis CSS da própria página de admin
  useEffect(() => {
    const root = document.documentElement
    root.style.setProperty('--app-bg', form.bg)
    root.style.setProperty('--app-header', form.header)
    root.style.setProperty('--app-header-text', form.header_text)
    root.style.setProperty('--app-primary', form.primary_color)
    root.style.setProperty('--app-primary-text', form.primary_text)
    root.style.setProperty('--app-card', form.card)
    root.style.setProperty('--app-border', form.border_color)
    root.style.setProperty('--app-accent', form.accent)
    root.style.setProperty('--app-text', form.text_color)
    root.style.setProperty('--app-text-muted', form.text_muted)
  }, [form])

  const onChange = (key: keyof Cores, value: string) => {
    setForm((p) => ({ ...p, [key]: value }))
  }

  const aplicarPaleta = (cores: Cores) => {
    // Aplica só as cores, mantém logo/nome configurados
    setForm((p) => ({ ...p, ...cores }))
  }

  const restaurar = () => {
    // Restaura cores ao padrão, mantém logo/nome
    setForm((p) => ({ ...p, ...CORES_DEFAULT }))
  }

  const salvar = async () => {
    setSaving(true)
    setError('')
    try {
      const res = await fetch('/api/tema', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(form),
      })
      const data = await res.json()
      if (!res.ok) {
        setError(data.error || 'Erro ao salvar')
        return
      }
      setSavedAt(Date.now())
      setTimeout(() => setSavedAt(null), 2500)
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return <div className="p-6 text-center text-slate-400">Carregando...</div>
  }

  return (
    <div className="p-4 sm:p-6 max-w-4xl mx-auto">
      <div className="mb-5 sm:mb-6">
        <h1 className="section-title flex items-center gap-2">
          <Palette className="w-6 h-6" /> Aparência do app
        </h1>
        <p className="text-slate-500 text-sm">
          Personalize as cores que aparecem para todos os usuários. As mudanças aplicam ao
          salvar.
        </p>
      </div>

      {/* Identidade visual */}
      <div className="card p-4 sm:p-5 mb-5">
        <div className="flex items-center gap-2 mb-3">
          <ImageIcon className="w-5 h-5 text-primary-700" />
          <h2 className="font-bold text-slate-800">Identidade visual</h2>
        </div>
        <p className="text-xs text-slate-500 mb-4">
          A logo aparece no header de todas as páginas. Pode mostrar só a logo, só o nome,
          ou os dois juntos.
        </p>

        <div className="grid grid-cols-1 sm:grid-cols-[180px_1fr] gap-4 items-start">
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">
              Logo da igreja
            </label>
            <ImageUpload
              label=""
              value={form.logo_url || ''}
              onChange={(url) =>
                setForm((p) => ({ ...p, logo_url: url || null }))
              }
              onUploadingChange={setUploading}
              aspectRatio="square"
              helperText="PNG transparente fica melhor"
            />
          </div>
          <div className="space-y-3">
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1">
                Nome da igreja (aparece ao lado da logo)
              </label>
              <input
                type="text"
                value={form.nome_igreja || ''}
                onChange={(e) =>
                  setForm((p) => ({ ...p, nome_igreja: e.target.value }))
                }
                maxLength={100}
                className="input-field"
                placeholder="Ex: Igreja Comunidade Cristã"
              />
              <p className="text-xs text-slate-400 mt-1">
                Em branco = usa o nome padrão do app
              </p>
            </div>
            <label className="flex items-center gap-2 cursor-pointer p-2 rounded hover:bg-slate-50">
              <input
                type="checkbox"
                checked={form.exibir_nome}
                onChange={(e) =>
                  setForm((p) => ({ ...p, exibir_nome: e.target.checked }))
                }
                className="w-4 h-4 accent-primary-700"
              />
              <span className="text-sm text-slate-700 font-medium">
                Exibir o nome ao lado da logo
              </span>
            </label>
            <p className="text-xs text-slate-500 -mt-1">
              Desmarque se quiser que apareça <strong>somente a logo</strong> no header.
            </p>

            {/* Mini preview do header */}
            <div
              className="rounded-xl border p-3 flex items-center gap-2.5 mt-2"
              style={{ background: form.header, borderColor: form.border_color }}
            >
              {form.logo_url ? (
                <div className="w-11 h-11 rounded-xl overflow-hidden bg-white flex-shrink-0">
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img
                    src={form.logo_url}
                    alt="Logo"
                    className="w-full h-full object-contain p-0.5"
                  />
                </div>
              ) : (
                <div
                  className="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0"
                  style={{ background: form.primary_color + '20' }}
                >
                  <ImageIcon className="w-5 h-5" style={{ color: form.primary_color }} />
                </div>
              )}
              {form.exibir_nome && (
                <span
                  className="font-bold text-base truncate"
                  style={{ color: form.header_text }}
                >
                  {form.nome_igreja || 'Sistema Igreja'}
                </span>
              )}
            </div>
          </div>
        </div>
      </div>
      
      {/* Backgrounds Customizados */}
      <div className="card p-4 sm:p-5 mb-5">
        <div className="flex items-center gap-2 mb-3">
          <ImageIcon className="w-5 h-5 text-primary-700" />
          <h2 className="font-bold text-slate-800">Backgrounds e Divisões</h2>
        </div>
        <p className="text-xs text-slate-500 mb-4">
          Personalize as imagens de fundo da tela de login e dos cards de divisões na Home.
        </p>

        <div className="grid grid-cols-1 sm:grid-cols-2 gap-6">
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">
              Fundo da Tela de Login
            </label>
            <ImageUpload
              label=""
              value={form.login_bg_url || ''}
              onChange={(url) =>
                setForm((p) => ({ ...p, login_bg_url: url || null }))
              }
              onUploadingChange={setUploading}
              helperText="Imagem de alta resolução"
            />
            <div className="mt-4">
              <label className="block text-sm font-medium text-slate-700 mb-1">
                Cor de Fundo do Login (Alternativa)
              </label>
              <div className="flex items-center gap-3 p-3 rounded-lg border border-slate-200 bg-slate-50">
                <input
                  type="color"
                  value={form.login_bg_color || '#1E3A8A'}
                  onChange={(e) => setForm(p => ({ ...p, login_bg_color: e.target.value.toUpperCase() }))}
                  className="w-10 h-10 rounded-lg cursor-pointer border-0 bg-transparent p-0"
                />
                <input
                  type="text"
                  value={form.login_bg_color || '#1E3A8A'}
                  onChange={(e) => setForm(p => ({ ...p, login_bg_color: e.target.value.toUpperCase() }))}
                  className="font-mono text-xs w-24 px-2 py-1.5 rounded border border-slate-300 bg-white uppercase"
                />
              </div>
            </div>
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">
              Fundo das Divisões (Home)
            </label>
            <div className="flex items-center gap-3 p-3 rounded-lg border border-slate-200 bg-slate-50">
              <input
                type="color"
                value={form.section_bg_color || '#1E40AF'}
                onChange={(e) => setForm(p => ({ ...p, section_bg_color: e.target.value.toUpperCase() }))}
                className="w-10 h-10 rounded-lg cursor-pointer border-0 bg-transparent p-0"
              />
              <div className="flex-1">
                <input
                  type="text"
                  value={form.section_bg_color || ''}
                  onChange={(e) => setForm(p => ({ ...p, section_bg_color: e.target.value.toUpperCase() }))}
                  placeholder="Padrão (Gradiente)"
                  className="font-mono text-xs w-full px-2 py-1.5 rounded border border-slate-300 bg-white uppercase"
                />
              </div>
              <button 
                type="button" 
                onClick={() => setForm(p => ({ ...p, section_bg_color: null }))}
                className="text-xs text-primary-600 hover:underline"
              >
                Limpar
              </button>
            </div>
            <p className="text-[10px] text-slate-400 mt-1">Deixe em branco para usar o degradê padrão.</p>
            
            <div className="mt-4">
              <label className="block text-sm font-medium text-slate-700 mb-1">
                Cor do Texto das Divisões
              </label>
              <div className="flex items-center gap-3 p-3 rounded-lg border border-slate-200 bg-slate-50">
                <input
                  type="color"
                  value={form.section_text_color || '#FFFFFF'}
                  onChange={(e) => setForm(p => ({ ...p, section_text_color: e.target.value.toUpperCase() }))}
                  className="w-10 h-10 rounded-lg cursor-pointer border-0 bg-transparent p-0"
                />
                <input
                  type="text"
                  value={form.section_text_color || '#FFFFFF'}
                  onChange={(e) => setForm(p => ({ ...p, section_text_color: e.target.value.toUpperCase() }))}
                  className="font-mono text-xs w-24 px-2 py-1.5 rounded border border-slate-300 bg-white uppercase"
                />
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* Paletas prontas */}
      <div className="card p-4 sm:p-5 mb-5">
        <h2 className="font-bold text-slate-800 mb-3">Paletas prontas</h2>
        <div className="grid grid-cols-2 sm:grid-cols-5 gap-2">
          {PALETAS_PRONTAS.map((p) => (
            <button
              key={p.nome}
              type="button"
              onClick={() => aplicarPaleta(p.cores)}
              className="group p-3 rounded-xl border border-slate-200 hover:border-primary-500 hover:shadow-sm transition-all text-left bg-white"
            >
              <div className="flex gap-1 mb-2">
                <span
                  className="w-5 h-5 rounded-full ring-1 ring-slate-200"
                  style={{ background: p.cores.primary_color }}
                />
                <span
                  className="w-5 h-5 rounded-full ring-1 ring-slate-200"
                  style={{ background: p.cores.accent }}
                />
                <span
                  className="w-5 h-5 rounded-full ring-1 ring-slate-200"
                  style={{ background: p.cores.bg }}
                />
              </div>
              <p className="text-xs font-semibold text-slate-700 group-hover:text-primary-700">
                {p.nome}
              </p>
            </button>
          ))}
        </div>
      </div>

      {/* Preview */}
      <div className="card p-4 sm:p-5 mb-5">
        <h2 className="font-bold text-slate-800 mb-3">Pré-visualização</h2>
        <div
          className="rounded-2xl overflow-hidden border"
          style={{ borderColor: form.border_color, background: form.bg }}
        >
          <div
            className="px-4 py-3 border-b flex items-center justify-between"
            style={{ background: form.header, borderColor: form.border_color }}
          >
            <span className="font-bold" style={{ color: form.header_text }}>
              Sistema Igreja
            </span>
            <span
              className="px-3 py-1.5 rounded-full text-xs font-semibold"
              style={{ background: form.primary_color, color: form.primary_text }}
            >
              Entrar
            </span>
          </div>
          <div className="p-4 grid grid-cols-2 gap-2">
            <div
              className="rounded-xl p-3"
              style={{ background: form.card, borderColor: form.border_color, borderWidth: 1 }}
            >
              <div
                className="w-8 h-8 rounded-md mb-2"
                style={{ background: form.primary_color }}
              />
              <p className="text-sm font-bold" style={{ color: form.text_color }}>
                Ministério
              </p>
              <p className="text-xs" style={{ color: form.text_muted }}>
                Descrição curta
              </p>
            </div>
            <div
              className="rounded-xl p-3"
              style={{ background: form.card, borderColor: form.border_color, borderWidth: 1 }}
            >
              <div
                className="w-8 h-8 rounded-md mb-2"
                style={{ background: form.accent }}
              />
              <p className="text-sm font-bold" style={{ color: form.text_color }}>
                Evento
              </p>
              <p className="text-xs" style={{ color: form.text_muted }}>
                Sábado, 19h
              </p>
            </div>
          </div>
        </div>
      </div>

      {/* Color pickers */}
      <div className="card p-4 sm:p-5 mb-5">
        <h2 className="font-bold text-slate-800 mb-4">Cores individuais</h2>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
          {CAMPOS.map((c) => (
            <div
              key={c.key}
              className="flex items-center gap-3 p-3 rounded-lg border border-slate-200 bg-slate-50"
            >
              <input
                type="color"
                value={form[c.key]}
                onChange={(e) => onChange(c.key, e.target.value.toUpperCase())}
                className="w-12 h-12 rounded-lg cursor-pointer flex-shrink-0 border-0 bg-transparent p-0"
                aria-label={c.label}
              />
              <div className="flex-1 min-w-0">
                <p className="font-semibold text-slate-800 text-sm">{c.label}</p>
                <p className="text-xs text-slate-500 truncate">{c.hint}</p>
              </div>
              <input
                type="text"
                value={form[c.key]}
                onChange={(e) => onChange(c.key, e.target.value.toUpperCase())}
                className="font-mono text-xs w-24 px-2 py-1.5 rounded border border-slate-300 bg-white uppercase"
                pattern="^#[0-9A-Fa-f]{6}$"
              />
            </div>
          ))}
        </div>
      </div>

      {error && (
        <div className="bg-red-50 border border-red-200 rounded-lg px-3 py-2 text-sm text-red-600 mb-3">
          {error}
        </div>
      )}

      <div className="sticky bottom-[calc(72px+env(safe-area-inset-bottom))] md:bottom-0 bg-slate-50/90 backdrop-blur-sm py-3 -mx-4 px-4 sm:-mx-6 sm:px-6 border-t border-slate-200 flex flex-col-reverse sm:flex-row gap-2 sm:justify-end">
        <button type="button" onClick={restaurar} className="btn-secondary">
          <RotateCcw className="w-4 h-4" /> Restaurar padrão
        </button>
        <button
          type="button"
          onClick={salvar}
          disabled={saving || uploading}
          className="btn-primary"
        >
          {savedAt ? (
            <>
              <Check className="w-4 h-4" /> Salvo
            </>
          ) : uploading ? (
            'Aguarde a logo...'
          ) : saving ? (
            'Salvando...'
          ) : (
            <>
              <Save className="w-4 h-4" /> Salvar tema
            </>
          )}
        </button>
      </div>
    </div>
  )
}
