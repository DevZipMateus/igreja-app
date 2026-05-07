'use client'

import { useState, useEffect, useCallback } from 'react'
import { Save, Check, RotateCcw, Palette } from 'lucide-react'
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
}

const PALETAS_PRONTAS = [
  {
    nome: 'Azul clássico',
    cores: { ...DEFAULT_TEMA },
  },
  {
    nome: 'Verde natural',
    cores: {
      ...DEFAULT_TEMA,
      header_text: '#14532D',
      primary_color: '#15803D',
      accent: '#F59E0B',
    },
  },
  {
    nome: 'Roxo elegante',
    cores: {
      ...DEFAULT_TEMA,
      header_text: '#581C87',
      primary_color: '#7C3AED',
      accent: '#F59E0B',
    },
  },
  {
    nome: 'Vermelho vibrante',
    cores: {
      ...DEFAULT_TEMA,
      header_text: '#7F1D1D',
      primary_color: '#DC2626',
      accent: '#F59E0B',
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
  key: keyof typeof DEFAULT_TEMA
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

  const onChange = (key: keyof typeof DEFAULT_TEMA, value: string) => {
    setForm((p) => ({ ...p, [key]: value }))
  }

  const aplicarPaleta = (cores: typeof DEFAULT_TEMA) => {
    setForm(cores)
  }

  const restaurar = () => {
    setForm(DEFAULT_TEMA)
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
          disabled={saving}
          className="btn-primary"
        >
          {savedAt ? (
            <>
              <Check className="w-4 h-4" /> Salvo
            </>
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
