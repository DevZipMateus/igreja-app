'use client'

import { useState } from 'react'
import { Plus, Pencil, Trash2, X, Check, Calendar, MapPin } from 'lucide-react'
import { format } from 'date-fns'
import { ptBR } from 'date-fns/locale'
import Modal from '@/components/Modal'
import type { Ministerio, Agenda } from '@/types'

interface AgendaForm {
  titulo: string
  descricao: string
  data_evento: string
  local_evento: string
  imagem_url: string
}

const emptyForm: AgendaForm = {
  titulo: '',
  descricao: '',
  data_evento: '',
  local_evento: '',
  imagem_url: '',
}

interface Props {
  ministerio: Ministerio
  agendas: Agenda[]
}

export default function LiderMinisterioSection({ ministerio, agendas: initialAgendas }: Props) {
  const [agendas, setAgendas] = useState<Agenda[]>(initialAgendas)
  const [modalOpen, setModalOpen] = useState(false)
  const [editing, setEditing] = useState<Agenda | null>(null)
  const [form, setForm] = useState<AgendaForm>(emptyForm)
  const [saving, setSaving] = useState(false)
  const [deleteConfirm, setDeleteConfirm] = useState<string | null>(null)
  const [error, setError] = useState('')

  const fetchAgendas = async () => {
    const res = await fetch(`/api/agendas?ministerio_id=${ministerio.id}&futuras=false`)
    const data = await res.json()
    setAgendas(data.agendas || [])
  }

  const openCreate = () => {
    setEditing(null)
    setForm(emptyForm)
    setError('')
    setModalOpen(true)
  }

  const openEdit = (a: Agenda) => {
    setEditing(a)
    setForm({
      titulo: a.titulo,
      descricao: a.descricao || '',
      data_evento: a.data_evento ? a.data_evento.slice(0, 16) : '',
      local_evento: a.local_evento || '',
      imagem_url: a.imagem_url || '',
    })
    setError('')
    setModalOpen(true)
  }

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
    const { name, value } = e.target
    setForm((prev) => ({ ...prev, [name]: value }))
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setSaving(true)
    setError('')

    try {
      const url = editing ? `/api/agendas/${editing.id}` : '/api/agendas'
      const method = editing ? 'PUT' : 'POST'
      const body = editing
        ? { ...form, imagem_url: form.imagem_url || null }
        : { ...form, ministerio_id: ministerio.id, imagem_url: form.imagem_url || null }

      const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
      })
      const data = await res.json()

      if (!res.ok) {
        setError(data.error || 'Erro ao salvar')
        return
      }

      await fetchAgendas()
      setModalOpen(false)
    } finally {
      setSaving(false)
    }
  }

  const handleDelete = async (id: string) => {
    const res = await fetch(`/api/agendas/${id}`, { method: 'DELETE' })
    if (res.ok) {
      await fetchAgendas()
      setDeleteConfirm(null)
    }
  }

  return (
    <div className="card overflow-hidden">
      <div className="bg-primary-700 px-5 py-4 flex items-center justify-between">
        <h2 className="font-bold text-white text-lg">{ministerio.nome}</h2>
        <button onClick={openCreate} className="btn-gold text-sm py-2">
          <Plus className="w-4 h-4" />
          Novo evento
        </button>
      </div>

      <div className="divide-y divide-slate-50">
        {agendas.length === 0 ? (
          <div className="px-5 py-8 text-center text-slate-400 text-sm">
            Nenhum evento cadastrado para este ministério
          </div>
        ) : (
          agendas.map((a) => (
            <div key={a.id} className="px-5 py-4 flex items-start justify-between gap-4 hover:bg-slate-50">
              <div className="flex-1 min-w-0">
                <p className="font-semibold text-slate-800 truncate">{a.titulo}</p>
                <div className="flex flex-wrap gap-3 mt-1 text-xs text-slate-500">
                  <span className="flex items-center gap-1">
                    <Calendar className="w-3.5 h-3.5" />
                    {format(new Date(a.data_evento), "d 'de' MMM 'de' yyyy • HH:mm", { locale: ptBR })}
                  </span>
                  {a.local_evento && (
                    <span className="flex items-center gap-1">
                      <MapPin className="w-3.5 h-3.5" />
                      {a.local_evento}
                    </span>
                  )}
                </div>
                {a.descricao && (
                  <p className="text-sm text-slate-500 mt-1 line-clamp-1">{a.descricao}</p>
                )}
              </div>
              <div className="flex gap-1 flex-shrink-0">
                <button
                  onClick={() => openEdit(a)}
                  className="p-2 rounded text-slate-400 hover:text-primary-600 hover:bg-primary-50"
                >
                  <Pencil className="w-4 h-4" />
                </button>
                {deleteConfirm === a.id ? (
                  <div className="flex gap-1">
                    <button onClick={() => handleDelete(a.id)} className="p-2 rounded text-red-600 hover:bg-red-50">
                      <Check className="w-4 h-4" />
                    </button>
                    <button onClick={() => setDeleteConfirm(null)} className="p-2 rounded text-slate-400 hover:bg-slate-100">
                      <X className="w-4 h-4" />
                    </button>
                  </div>
                ) : (
                  <button
                    onClick={() => setDeleteConfirm(a.id)}
                    className="p-2 rounded text-slate-400 hover:text-red-600 hover:bg-red-50"
                  >
                    <Trash2 className="w-4 h-4" />
                  </button>
                )}
              </div>
            </div>
          ))
        )}
      </div>

      <Modal
        isOpen={modalOpen}
        onClose={() => setModalOpen(false)}
        title={editing ? 'Editar Evento' : 'Novo Evento'}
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
              placeholder="Nome do evento"
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Data e hora *</label>
            <input
              name="data_evento"
              type="datetime-local"
              value={form.data_evento}
              onChange={handleChange}
              required
              className="input-field"
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Local</label>
            <input
              name="local_evento"
              type="text"
              value={form.local_evento}
              onChange={handleChange}
              className="input-field"
              placeholder="Ex: Salão Principal"
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Descrição</label>
            <textarea
              name="descricao"
              value={form.descricao}
              onChange={handleChange}
              rows={3}
              className="input-field resize-none"
              placeholder="Detalhes do evento..."
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">URL da imagem</label>
            <input
              name="imagem_url"
              type="url"
              value={form.imagem_url}
              onChange={handleChange}
              className="input-field"
              placeholder="https://..."
            />
          </div>
          <div className="flex gap-3 pt-2">
            <button type="button" onClick={() => setModalOpen(false)} className="btn-secondary flex-1">
              Cancelar
            </button>
            <button type="submit" disabled={saving} className="btn-primary flex-1">
              {saving ? 'Salvando...' : editing ? 'Salvar' : 'Criar evento'}
            </button>
          </div>
        </form>
      </Modal>
    </div>
  )
}
