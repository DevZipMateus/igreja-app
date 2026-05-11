'use client'

import { useState, useEffect, useCallback } from 'react'
import { Save, Check, Info, Images } from 'lucide-react'
import ImageUpload from '@/components/ImageUpload'
import GaleriaUpload from '@/components/GaleriaUpload'
import type { PaginaSobre } from '@/types'

const empty: Partial<PaginaSobre> = {
  titulo: 'Sobre a Igreja',
  subtitulo: '',
  historia: '',
  missao: '',
  visao: '',
  valores: '',
  endereco: '',
  telefone: '',
  email: '',
  instagram: '',
  facebook: '',
  youtube: '',
  imagem_url: '',
  galeria: [],
}

export default function SobreAdminPage() {
  const [form, setForm] = useState<Partial<PaginaSobre>>(empty)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [uploading, setUploading] = useState(false)
  const [error, setError] = useState('')
  const [savedAt, setSavedAt] = useState<number | null>(null)

  const fetchPagina = useCallback(async () => {
    try {
      const res = await fetch('/api/sobre')
      const data = await res.json()
      if (data.pagina) setForm({ ...empty, ...data.pagina })
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    fetchPagina()
  }, [fetchPagina])

  const onChange = (
    e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>
  ) => {
    setForm((prev) => ({ ...prev, [e.target.name]: e.target.value }))
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setSaving(true)
    setError('')
    try {
      const payload = Object.fromEntries(
        Object.entries(form).map(([k, v]) => [k, v === '' ? null : v])
      )
      const res = await fetch('/api/sobre', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      })
      const data = await res.json()
      if (!res.ok) {
        setError(data.error || 'Erro ao salvar')
        return
      }
      setForm({ ...empty, ...data.pagina })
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
    <div className="p-4 sm:p-6 max-w-3xl mx-auto">
      <div className="mb-5 sm:mb-6">
        <h1 className="section-title">Página &quot;Sobre a Igreja&quot;</h1>
        <p className="text-slate-500 text-sm">
          Conteúdo exibido na página pública /sobre
        </p>
      </div>

      <div className="flex items-start gap-2 bg-blue-50 text-blue-700 rounded-lg p-3 text-sm mb-5">
        <Info className="w-4 h-4 mt-0.5 flex-shrink-0" />
        <span>
          Deixe os campos em branco para ocultar essa seção da página pública.
        </span>
      </div>

      <form onSubmit={handleSubmit} className="space-y-5">
        <div className="card p-4 sm:p-5 space-y-4">
          <h2 className="font-bold text-slate-800">Identificação</h2>

          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">
              Título *
            </label>
            <input
              name="titulo"
              type="text"
              value={form.titulo || ''}
              onChange={onChange}
              required
              className="input-field"
              placeholder="Ex: Sobre a Igreja Comunidade Cristã"
            />
          </div>

          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">
              Subtítulo / lema
            </label>
            <input
              name="subtitulo"
              type="text"
              value={form.subtitulo || ''}
              onChange={onChange}
              className="input-field"
              placeholder="Ex: Uma família em Cristo desde 1985"
            />
          </div>

          <ImageUpload
            label="Imagem de capa"
            value={form.imagem_url || ''}
            onChange={(url) => setForm((p) => ({ ...p, imagem_url: url }))}
            onUploadingChange={setUploading}
            aspectRatio="wide"
            helperText="Aparece no topo da página /sobre. Recomendado: imagem horizontal."
          />
        </div>

        <div className="card p-4 sm:p-5 space-y-3">
          <div className="flex items-center gap-2">
            <Images className="w-5 h-5 text-primary-700" />
            <h2 className="font-bold text-slate-800">Galeria de fotos</h2>
          </div>
          <p className="text-xs text-slate-500">
            Aparece como carrossel automático (3 segundos) na página &quot;Sobre&quot;. Toque
            em uma foto pra expandir. Use as setas para reordenar.
          </p>
          <GaleriaUpload
            value={form.galeria || []}
            onChange={(urls) => setForm((p) => ({ ...p, galeria: urls }))}
            onUploadingChange={setUploading}
          />
        </div>

        <div className="card p-4 sm:p-5 space-y-4">
          <h2 className="font-bold text-slate-800">Conteúdo</h2>

          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">
              Nossa história
            </label>
            <textarea
              name="historia"
              value={form.historia || ''}
              onChange={onChange}
              rows={6}
              className="input-field resize-y"
              placeholder="Conte a trajetória da igreja, fundação, marcos importantes..."
            />
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1">
                Missão
              </label>
              <textarea
                name="missao"
                value={form.missao || ''}
                onChange={onChange}
                rows={4}
                className="input-field resize-y"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1">
                Visão
              </label>
              <textarea
                name="visao"
                value={form.visao || ''}
                onChange={onChange}
                rows={4}
                className="input-field resize-y"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1">
                Valores
              </label>
              <textarea
                name="valores"
                value={form.valores || ''}
                onChange={onChange}
                rows={4}
                className="input-field resize-y"
              />
            </div>
          </div>
        </div>

        <div className="card p-4 sm:p-5 space-y-4">
          <h2 className="font-bold text-slate-800">Contato</h2>

          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">
              Endereço
            </label>
            <input
              name="endereco"
              type="text"
              value={form.endereco || ''}
              onChange={onChange}
              className="input-field"
              placeholder="Rua, nº, bairro — Cidade/UF"
            />
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1">
                Telefone
              </label>
              <input
                name="telefone"
                type="tel"
                value={form.telefone || ''}
                onChange={onChange}
                className="input-field"
                placeholder="(00) 00000-0000"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1">
                E-mail
              </label>
              <input
                name="email"
                type="email"
                value={form.email || ''}
                onChange={onChange}
                className="input-field"
                placeholder="contato@igreja.com.br"
              />
            </div>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1">
                Instagram
              </label>
              <input
                name="instagram"
                type="url"
                value={form.instagram || ''}
                onChange={onChange}
                className="input-field"
                placeholder="https://instagram.com/..."
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1">
                Facebook
              </label>
              <input
                name="facebook"
                type="url"
                value={form.facebook || ''}
                onChange={onChange}
                className="input-field"
                placeholder="https://facebook.com/..."
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1">
                YouTube
              </label>
              <input
                name="youtube"
                type="url"
                value={form.youtube || ''}
                onChange={onChange}
                className="input-field"
                placeholder="https://youtube.com/..."
              />
            </div>
          </div>
        </div>

        {error && (
          <div className="bg-red-50 border border-red-200 rounded-lg px-3 py-2 text-sm text-red-600">
            {error}
          </div>
        )}

        <div className="sticky bottom-[calc(72px+env(safe-area-inset-bottom))] md:bottom-0 bg-slate-50/90 backdrop-blur-sm py-3 -mx-4 px-4 sm:-mx-6 sm:px-6 border-t border-slate-200">
          <button
            type="submit"
            disabled={saving || uploading}
            className="btn-primary w-full sm:w-auto sm:ml-auto sm:flex"
          >
            {savedAt ? (
              <>
                <Check className="w-4 h-4" /> Salvo
              </>
            ) : uploading ? (
              <>Aguarde a imagem...</>
            ) : saving ? (
              <>Salvando...</>
            ) : (
              <>
                <Save className="w-4 h-4" /> Salvar alterações
              </>
            )}
          </button>
        </div>
      </form>
    </div>
  )
}
