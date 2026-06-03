'use client'

import { useState, useEffect, useCallback } from 'react'
import { Plus, Pencil, Trash2, X, Check, ToggleLeft, ToggleRight, Image as ImageIcon } from 'lucide-react'
import Modal from '@/components/Modal'
import ImageUpload from '@/components/ImageUpload'
import type { Banner } from '@/types'

interface BannerForm {
  titulo: string
  descricao: string
  imagem_url: string
  link_url: string
  ordem: number
  ativo: boolean
  data_evento: string
  local_evento: string
  valor: string
  vestimenta: string
  o_que_levar: string
  link_inscricao: string
}

const emptyForm: BannerForm = {
  titulo: '',
  descricao: '',
  imagem_url: '',
  link_url: '',
  ordem: 0,
  ativo: true,
  data_evento: '',
  local_evento: '',
  valor: '',
  vestimenta: '',
  o_que_levar: '',
  link_inscricao: '',
}

export default function BannersPage() {
  const [banners, setBanners] = useState<Banner[]>([])
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [uploading, setUploading] = useState(false)
  const [modalOpen, setModalOpen] = useState(false)
  const [editing, setEditing] = useState<Banner | null>(null)
  const [form, setForm] = useState<BannerForm>(emptyForm)
  const [deleteConfirm, setDeleteConfirm] = useState<string | null>(null)
  const [error, setError] = useState('')

  const fetchBanners = useCallback(async () => {
    const res = await fetch('/api/banners?all=1')
    const data = await res.json()
    setBanners(data.banners || [])
    setLoading(false)
  }, [])

  useEffect(() => { fetchBanners() }, [fetchBanners])

  const openCreate = () => {
    setEditing(null)
    setForm(emptyForm)
    setError('')
    setModalOpen(true)
  }

  const openEdit = (b: Banner) => {
    setEditing(b)
    setForm({
      titulo: b.titulo,
      descricao: b.descricao || '',
      imagem_url: b.imagem_url,
      link_url: b.link_url || '',
      ordem: b.ordem,
      ativo: b.ativo,
      data_evento: b.data_evento ? b.data_evento.slice(0, 16) : '',
      local_evento: b.local_evento || '',
      valor: b.valor === null || b.valor === undefined ? '' : String(b.valor),
      vestimenta: b.vestimenta || '',
      o_que_levar: b.o_que_levar || '',
      link_inscricao: b.link_inscricao || '',
    })
    setError('')
    setModalOpen(true)
  }

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
    const { name, value, type } = e.target
    const checked = (e.target as HTMLInputElement).checked
    setForm((prev) => ({
      ...prev,
      [name]: type === 'checkbox' ? checked : type === 'number' ? Number(value) : value,
    }))
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setSaving(true)
    setError('')

    try {
      const url = editing ? `/api/banners/${editing.id}` : '/api/banners'
      const method = editing ? 'PUT' : 'POST'

      const payload = {
        ...form,
        descricao: form.descricao || null,
        link_url: form.link_url || null,
        data_evento: form.data_evento || null,
        local_evento: form.local_evento || null,
        valor: form.valor === '' ? null : Number(form.valor),
        vestimenta: form.vestimenta || null,
        o_que_levar: form.o_que_levar || null,
        link_inscricao: form.link_inscricao || null,
      }
      const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      })
      const data = await res.json()

      if (!res.ok) {
        setError(data.error || 'Erro ao salvar')
        return
      }

      await fetchBanners()
      setModalOpen(false)
    } finally {
      setSaving(false)
    }
  }

  const handleDelete = async (id: string) => {
    const res = await fetch(`/api/banners/${id}`, { method: 'DELETE' })
    if (res.ok) {
      await fetchBanners()
      setDeleteConfirm(null)
    }
  }

  return (
    <div className="p-4 sm:p-6 max-w-5xl mx-auto">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5 sm:mb-6">
        <div>
          <h1 className="section-title">Banners</h1>
          <p className="text-slate-500 text-sm">
            Gerencie os banners de eventos exibidos no carrossel da home
          </p>
        </div>
        <button onClick={openCreate} className="btn-primary w-full sm:w-auto">
          <Plus className="w-4 h-4" />
          Novo Banner
        </button>
      </div>

      {loading ? (
        <div className="text-center py-12 text-slate-400">Carregando...</div>
      ) : banners.length === 0 ? (
        <div className="card p-12 text-center text-slate-400">
          <ImageIcon className="w-12 h-12 mx-auto mb-3 opacity-40" />
          <p className="font-medium">Nenhum banner cadastrado</p>
          <p className="text-sm mt-1">Crie banners para exibir eventos em destaque na home.</p>
        </div>
      ) : (
        <div className="space-y-4">
          {banners.map((b) => (
            <div key={b.id} className="card overflow-hidden">
              <div className="flex flex-col sm:flex-row">
                <div className="relative w-full sm:w-56 h-32 sm:h-auto bg-slate-100 flex-shrink-0">
                  {b.imagem_url ? (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img
                      src={b.imagem_url}
                      alt={b.titulo}
                      className="w-full h-full object-cover"
                    />
                  ) : (
                    <div className="w-full h-full flex items-center justify-center text-slate-300">
                      <ImageIcon className="w-8 h-8" />
                    </div>
                  )}
                </div>
                <div className="flex-1 p-4 flex flex-col sm:flex-row sm:items-center gap-3">
                  <div className="flex-1 min-w-0">
                    <div className="flex items-center gap-2 mb-1">
                      <h3 className="font-bold text-slate-800 truncate">{b.titulo}</h3>
                      {b.ativo ? (
                        <ToggleRight className="w-4 h-4 text-green-500 flex-shrink-0" />
                      ) : (
                        <ToggleLeft className="w-4 h-4 text-slate-400 flex-shrink-0" />
                      )}
                    </div>
                    <p className="text-xs text-slate-400 mb-1">Ordem: {b.ordem}</p>
                    {b.descricao && (
                      <p className="text-sm text-slate-500 line-clamp-2">{b.descricao}</p>
                    )}
                    {b.link_url && (
                      <p className="text-xs text-primary-600 mt-1 truncate">→ {b.link_url}</p>
                    )}
                  </div>
                  <div className="flex gap-1 sm:flex-col lg:flex-row">
                    <button
                      onClick={() => openEdit(b)}
                      className="p-2 rounded-lg text-slate-400 hover:text-primary-600 hover:bg-primary-50"
                    >
                      <Pencil className="w-4 h-4" />
                    </button>
                    {deleteConfirm === b.id ? (
                      <div className="flex gap-1">
                        <button
                          onClick={() => handleDelete(b.id)}
                          className="p-2 rounded-lg text-red-600 hover:bg-red-50"
                        >
                          <Check className="w-4 h-4" />
                        </button>
                        <button
                          onClick={() => setDeleteConfirm(null)}
                          className="p-2 rounded-lg text-slate-400 hover:bg-slate-100"
                        >
                          <X className="w-4 h-4" />
                        </button>
                      </div>
                    ) : (
                      <button
                        onClick={() => setDeleteConfirm(b.id)}
                        className="p-2 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50"
                      >
                        <Trash2 className="w-4 h-4" />
                      </button>
                    )}
                  </div>
                </div>
              </div>
            </div>
          ))}
        </div>
      )}

      <Modal
        isOpen={modalOpen}
        onClose={() => setModalOpen(false)}
        title={editing ? 'Editar Banner' : 'Novo Banner'}
      >
        {error && (
          <div className="mb-4 bg-red-50 border border-red-200 rounded-lg px-3 py-2 text-sm text-red-600">
            {error}
          </div>
        )}
        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Título *</label>
            <input
              name="titulo"
              type="text"
              value={form.titulo}
              onChange={handleChange}
              required
              className="input-field"
              placeholder="Ex: Conferência de Jovens 2026"
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Descrição</label>
            <textarea
              name="descricao"
              value={form.descricao}
              onChange={handleChange}
              rows={2}
              className="input-field resize-none"
              placeholder="Texto curto exibido sobre o banner..."
            />
          </div>
          <ImageUpload
            label="Imagem do banner *"
            value={form.imagem_url}
            onChange={(url) => setForm((p) => ({ ...p, imagem_url: url }))}
            onUploadingChange={setUploading}
            aspectRatio="video"
            helperText="Recomendado: imagem horizontal 16:9"
          />
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">
              Link de destino do banner (opcional)
            </label>
            <input
              name="link_url"
              type="text"
              value={form.link_url}
              onChange={handleChange}
              className="input-field"
              placeholder="/ministerio/jovens ou https://..."
            />
            <p className="text-xs text-slate-400 mt-1">
              Se preenchido, clicar no banner abre este link em vez de mostrar os detalhes
            </p>
          </div>

          <div className="border-t border-slate-100 pt-4 mt-4">
            <h3 className="text-sm font-bold text-slate-800 mb-1">
              Detalhes do evento (opcional)
            </h3>
            <p className="text-xs text-slate-500 mb-3">
              Preencha para que apareça também na página de Eventos com modal de detalhes.
            </p>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label className="block text-sm font-medium text-slate-700 mb-1">
                  Data e hora
                </label>
                <input
                  name="data_evento"
                  type="datetime-local"
                  value={form.data_evento}
                  onChange={handleChange}
                  className="input-field"
                />
              </div>
              <div>
                <label className="block text-sm font-medium text-slate-700 mb-1">
                  Valor (R$)
                </label>
                <input
                  name="valor"
                  type="number"
                  step="0.01"
                  min="0"
                  value={form.valor}
                  onChange={handleChange}
                  className="input-field"
                  placeholder="0 = gratuito"
                />
              </div>
            </div>

            <div className="mt-3">
              <label className="block text-sm font-medium text-slate-700 mb-1">Local</label>
              <input
                name="local_evento"
                type="text"
                value={form.local_evento}
                onChange={handleChange}
                className="input-field"
                placeholder="Ex: Templo principal"
              />
            </div>

            <div className="mt-3">
              <label className="block text-sm font-medium text-slate-700 mb-1">
                Vestimenta sugerida
              </label>
              <input
                name="vestimenta"
                type="text"
                value={form.vestimenta}
                onChange={handleChange}
                className="input-field"
                placeholder="Ex: Roupa branca, esporte fino..."
              />
            </div>

            <div className="mt-3">
              <label className="block text-sm font-medium text-slate-700 mb-1">
                O que levar
              </label>
              <input
                name="o_que_levar"
                type="text"
                value={form.o_que_levar}
                onChange={handleChange}
                className="input-field"
                placeholder="Ex: Bíblia, água, lanche..."
              />
            </div>

            <div className="mt-3">
              <label className="block text-sm font-medium text-slate-700 mb-1">
                Link de inscrição (Google Forms etc.)
              </label>
              <input
                name="link_inscricao"
                type="url"
                value={form.link_inscricao}
                onChange={handleChange}
                className="input-field"
                placeholder="https://docs.google.com/forms/..."
              />
              <p className="text-xs text-slate-400 mt-1">
                Aparece como botão verde no modal do evento
              </p>
            </div>
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Ordem</label>
            <input
              name="ordem"
              type="number"
              value={form.ordem}
              onChange={handleChange}
              className="input-field"
              placeholder="0"
            />
            <p className="text-xs text-slate-400 mt-1">Menor número aparece primeiro</p>
          </div>
          <label className="flex items-center gap-2 cursor-pointer">
            <input
              name="ativo"
              type="checkbox"
              checked={form.ativo}
              onChange={handleChange}
              className="w-4 h-4 accent-primary-700"
            />
            <span className="text-sm text-slate-700">Banner ativo (visível no carrossel)</span>
          </label>
          <div className="flex gap-3 pt-2">
            <button type="button" onClick={() => setModalOpen(false)} className="btn-secondary flex-1">
              Cancelar
            </button>
            <button type="submit" disabled={saving || uploading} className="btn-primary flex-1">
              {uploading ? 'Aguarde a imagem...' : saving ? 'Salvando...' : editing ? 'Salvar' : 'Criar'}
            </button>
          </div>
        </form>
      </Modal>
    </div>
  )
}
