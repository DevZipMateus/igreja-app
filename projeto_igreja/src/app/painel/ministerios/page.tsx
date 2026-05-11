'use client'

import { useState, useEffect, useCallback } from 'react'
import { Plus, Pencil, Trash2, X, Check, ToggleLeft, ToggleRight } from 'lucide-react'
import Modal from '@/components/Modal'
import ImageUpload from '@/components/ImageUpload'
import type { Ministerio } from '@/types'

interface MinisterioForm {
  nome: string
  descricao: string
  slug: string
  imagem_capa: string
  ativo: boolean
}

const emptyForm: MinisterioForm = { nome: '', descricao: '', slug: '', imagem_capa: '', ativo: true }

export default function MinisteriosPage() {
  const [ministerios, setMinisterios] = useState<Ministerio[]>([])
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [uploading, setUploading] = useState(false)
  const [modalOpen, setModalOpen] = useState(false)
  const [editing, setEditing] = useState<Ministerio | null>(null)
  const [form, setForm] = useState<MinisterioForm>(emptyForm)
  const [deleteConfirm, setDeleteConfirm] = useState<string | null>(null)
  const [error, setError] = useState('')

  const fetchMinisterios = useCallback(async () => {
    const res = await fetch('/api/ministerios')
    const data = await res.json()
    // Para o admin, buscar todos (incluindo inativos via query direta)
    setMinisterios(data.ministerios || [])
    setLoading(false)
  }, [])

  useEffect(() => { fetchMinisterios() }, [fetchMinisterios])

  const openCreate = () => {
    setEditing(null)
    setForm(emptyForm)
    setError('')
    setModalOpen(true)
  }

  const openEdit = (m: Ministerio) => {
    setEditing(m)
    setForm({
      nome: m.nome,
      descricao: m.descricao || '',
      slug: m.slug,
      imagem_capa: m.imagem_capa || '',
      ativo: m.ativo,
    })
    setError('')
    setModalOpen(true)
  }

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
    const { name, value, type } = e.target
    const checked = (e.target as HTMLInputElement).checked
    setForm((prev) => ({
      ...prev,
      [name]: type === 'checkbox' ? checked : value,
    }))
    // Auto-gerar slug a partir do nome
    if (name === 'nome' && !editing) {
      const slug = value
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/\s+/g, '-')
        .replace(/[^a-z0-9-]/g, '')
      setForm((prev) => ({ ...prev, [name]: value, slug }))
    }
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setSaving(true)
    setError('')

    try {
      const url = editing ? `/api/ministerios/${editing.id}` : '/api/ministerios'
      const method = editing ? 'PUT' : 'POST'

      const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(form),
      })
      const data = await res.json()

      if (!res.ok) {
        setError(data.error || 'Erro ao salvar')
        return
      }

      await fetchMinisterios()
      setModalOpen(false)
    } finally {
      setSaving(false)
    }
  }

  const handleDelete = async (id: string) => {
    const res = await fetch(`/api/ministerios/${id}`, { method: 'DELETE' })
    if (res.ok) {
      await fetchMinisterios()
      setDeleteConfirm(null)
    }
  }

  return (
    <div className="p-4 sm:p-6 max-w-5xl mx-auto">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5 sm:mb-6">
        <div>
          <h1 className="section-title">Ministérios</h1>
          <p className="text-slate-500 text-sm">Gerencie os ministérios da igreja</p>
        </div>
        <button onClick={openCreate} className="btn-primary w-full sm:w-auto">
          <Plus className="w-4 h-4" />
          Novo Ministério
        </button>
      </div>

      {loading ? (
        <div className="text-center py-12 text-slate-400">Carregando...</div>
      ) : (
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
          {ministerios.map((m) => (
            <div key={m.id} className="card p-5">
              <div className="flex items-start justify-between gap-3">
                <div className="flex-1 min-w-0">
                  <div className="flex items-center gap-2 mb-1">
                    <h3 className="font-bold text-slate-800 truncate">{m.nome}</h3>
                    {m.ativo ? (
                      <ToggleRight className="w-4 h-4 text-green-500 flex-shrink-0" />
                    ) : (
                      <ToggleLeft className="w-4 h-4 text-slate-400 flex-shrink-0" />
                    )}
                  </div>
                  <p className="text-xs text-slate-400 mb-2">/{m.slug}</p>
                  {m.descricao && (
                    <p className="text-sm text-slate-500 line-clamp-2">{m.descricao}</p>
                  )}
                </div>
                <div className="flex gap-1">
                  <button
                    onClick={() => openEdit(m)}
                    className="p-2 rounded-lg text-slate-400 hover:text-primary-600 hover:bg-primary-50"
                  >
                    <Pencil className="w-4 h-4" />
                  </button>
                  {deleteConfirm === m.id ? (
                    <div className="flex gap-1">
                      <button
                        onClick={() => handleDelete(m.id)}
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
                      onClick={() => setDeleteConfirm(m.id)}
                      className="p-2 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50"
                    >
                      <Trash2 className="w-4 h-4" />
                    </button>
                  )}
                </div>
              </div>
            </div>
          ))}
          {ministerios.length === 0 && (
            <div className="col-span-2 text-center py-12 text-slate-400">
              Nenhum ministério cadastrado
            </div>
          )}
        </div>
      )}

      <Modal
        isOpen={modalOpen}
        onClose={() => setModalOpen(false)}
        title={editing ? 'Editar Ministério' : 'Novo Ministério'}
      >
        {error && (
          <div className="mb-4 bg-red-50 border border-red-200 rounded-lg px-3 py-2 text-sm text-red-600">
            {error}
          </div>
        )}
        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Nome *</label>
            <input
              name="nome"
              type="text"
              value={form.nome}
              onChange={handleChange}
              required
              className="input-field"
              placeholder="Ex: Ministério de Jovens"
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Slug *</label>
            <input
              name="slug"
              type="text"
              value={form.slug}
              onChange={handleChange}
              required
              className="input-field"
              placeholder="Ex: jovens"
              pattern="[a-z0-9\-]+"
            />
            <p className="text-xs text-slate-400 mt-1">URL: /ministerio/{form.slug || 'slug'}</p>
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Descrição</label>
            <textarea
              name="descricao"
              value={form.descricao}
              onChange={handleChange}
              rows={3}
              className="input-field resize-none"
              placeholder="Breve descrição do ministério..."
            />
          </div>
          <ImageUpload
            label="Imagem de capa"
            value={form.imagem_capa}
            onChange={(url) => setForm((p) => ({ ...p, imagem_capa: url }))}
            onUploadingChange={setUploading}
            aspectRatio="square"
            helperText="Aparece no card do ministério na home"
          />
          <label className="flex items-center gap-2 cursor-pointer">
            <input
              name="ativo"
              type="checkbox"
              checked={form.ativo}
              onChange={handleChange}
              className="w-4 h-4 accent-primary-700"
            />
            <span className="text-sm text-slate-700">Ministério ativo (visível publicamente)</span>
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
