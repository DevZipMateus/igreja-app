'use client'

import { useState, useEffect, useCallback } from 'react'
import { Plus, Pencil, Trash2, X, Check, MapPin } from 'lucide-react'
import Modal from '@/components/Modal'
import type { PGM } from '@/types'

const diasSemana = [
  'Segunda-feira', 'Terça-feira', 'Quarta-feira',
  'Quinta-feira', 'Sexta-feira', 'Sábado', 'Domingo',
]

interface PGMForm {
  nome_grupo: string
  lider_pgm: string
  endereco: string
  link_maps: string
  dia_semana: string
  horario: string
  ativo: boolean
}

const emptyForm: PGMForm = {
  nome_grupo: '',
  lider_pgm: '',
  endereco: '',
  link_maps: '',
  dia_semana: 'Terça-feira',
  horario: '19:30',
  ativo: true,
}

export default function PGMsAdminPage() {
  const [pgms, setPgms] = useState<PGM[]>([])
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [modalOpen, setModalOpen] = useState(false)
  const [editing, setEditing] = useState<PGM | null>(null)
  const [form, setForm] = useState<PGMForm>(emptyForm)
  const [deleteConfirm, setDeleteConfirm] = useState<string | null>(null)
  const [error, setError] = useState('')

  const fetchPGMs = useCallback(async () => {
    const res = await fetch('/api/pgms')
    const data = await res.json()
    setPgms(data.pgms || [])
    setLoading(false)
  }, [])

  useEffect(() => { fetchPGMs() }, [fetchPGMs])

  const openCreate = () => {
    setEditing(null)
    setForm(emptyForm)
    setError('')
    setModalOpen(true)
  }

  const openEdit = (p: PGM) => {
    setEditing(p)
    setForm({
      nome_grupo: p.nome_grupo,
      lider_pgm: p.lider_pgm,
      endereco: p.endereco,
      link_maps: p.link_maps || '',
      dia_semana: p.dia_semana,
      horario: p.horario,
      ativo: p.ativo,
    })
    setError('')
    setModalOpen(true)
  }

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
    const { name, value, type } = e.target
    const checked = (e.target as HTMLInputElement).checked
    setForm((prev) => ({ ...prev, [name]: type === 'checkbox' ? checked : value }))
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setSaving(true)
    setError('')

    try {
      const url = editing ? `/api/pgms/${editing.id}` : '/api/pgms'
      const method = editing ? 'PUT' : 'POST'

      const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ...form, link_maps: form.link_maps || null }),
      })
      const data = await res.json()

      if (!res.ok) {
        setError(data.error || 'Erro ao salvar')
        return
      }

      await fetchPGMs()
      setModalOpen(false)
    } finally {
      setSaving(false)
    }
  }

  const handleDelete = async (id: string) => {
    const res = await fetch(`/api/pgms/${id}`, { method: 'DELETE' })
    if (res.ok) {
      await fetchPGMs()
      setDeleteConfirm(null)
    }
  }

  return (
    <div className="p-4 sm:p-6 max-w-5xl mx-auto">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5 sm:mb-6">
        <div>
          <h1 className="section-title">PGMs</h1>
          <p className="text-slate-500 text-sm">Gerencie os pequenos grupos de membros</p>
        </div>
        <button onClick={openCreate} className="btn-primary w-full sm:w-auto">
          <Plus className="w-4 h-4" />
          Novo PGM
        </button>
      </div>

      {loading ? (
        <div className="text-center py-12 text-slate-400">Carregando...</div>
      ) : (
        <div className="card overflow-x-auto hidden md:block">
          <table className="w-full text-sm">
            <thead>
              <tr className="bg-slate-50 text-left">
                <th className="px-5 py-3 font-semibold text-slate-600">Grupo</th>
                <th className="px-5 py-3 font-semibold text-slate-600">Líder</th>
                <th className="px-5 py-3 font-semibold text-slate-600">Dia / Horário</th>
                <th className="px-5 py-3 font-semibold text-slate-600">Status</th>
                <th className="px-5 py-3 font-semibold text-slate-600">Ações</th>
              </tr>
            </thead>
            <tbody>
              {pgms.map((p) => (
                <tr key={p.id} className="border-t border-slate-50 hover:bg-slate-50">
                  <td className="px-5 py-3">
                    <div className="font-medium text-slate-800">{p.nome_grupo}</div>
                    <div className="flex items-center gap-1 text-slate-400 text-xs mt-0.5">
                      <MapPin className="w-3 h-3" />
                      {p.endereco}
                    </div>
                  </td>
                  <td className="px-5 py-3 text-slate-600">{p.lider_pgm}</td>
                  <td className="px-5 py-3 text-slate-600">{p.dia_semana} • {p.horario}</td>
                  <td className="px-5 py-3">
                    <span className={`badge ${p.ativo ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500'}`}>
                      {p.ativo ? 'Ativo' : 'Inativo'}
                    </span>
                  </td>
                  <td className="px-5 py-3">
                    <div className="flex items-center gap-2">
                      <button
                        onClick={() => openEdit(p)}
                        className="p-1.5 rounded text-slate-400 hover:text-primary-600 hover:bg-primary-50"
                      >
                        <Pencil className="w-4 h-4" />
                      </button>
                      {deleteConfirm === p.id ? (
                        <div className="flex gap-1">
                          <button
                            onClick={() => handleDelete(p.id)}
                            className="p-1.5 rounded text-red-600 hover:bg-red-50"
                          >
                            <Check className="w-4 h-4" />
                          </button>
                          <button
                            onClick={() => setDeleteConfirm(null)}
                            className="p-1.5 rounded text-slate-400 hover:bg-slate-100"
                          >
                            <X className="w-4 h-4" />
                          </button>
                        </div>
                      ) : (
                        <button
                          onClick={() => setDeleteConfirm(p.id)}
                          className="p-1.5 rounded text-slate-400 hover:text-red-600 hover:bg-red-50"
                        >
                          <Trash2 className="w-4 h-4" />
                        </button>
                      )}
                    </div>
                  </td>
                </tr>
              ))}
              {pgms.length === 0 && (
                <tr>
                  <td colSpan={5} className="px-5 py-8 text-center text-slate-400">
                    Nenhum PGM cadastrado
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      )}

      {/* Cards mobile */}
      {!loading && (
        <div className="md:hidden space-y-3">
          {pgms.length === 0 && (
            <div className="card p-6 text-center text-slate-400 text-sm">
              Nenhum PGM cadastrado
            </div>
          )}
          {pgms.map((p) => (
            <div key={p.id} className="card p-4">
              <div className="flex items-start justify-between gap-3">
                <div className="min-w-0 flex-1">
                  <div className="flex items-center gap-2 flex-wrap">
                    <h3 className="font-bold text-slate-800 text-sm truncate">
                      {p.nome_grupo}
                    </h3>
                    <span
                      className={`badge ${
                        p.ativo
                          ? 'bg-green-100 text-green-700'
                          : 'bg-slate-100 text-slate-500'
                      }`}
                    >
                      {p.ativo ? 'Ativo' : 'Inativo'}
                    </span>
                  </div>
                  <p className="text-xs text-slate-500 mt-1">Líder: {p.lider_pgm}</p>
                  <p className="text-xs text-slate-500">
                    {p.dia_semana} • {p.horario}
                  </p>
                  <p className="flex items-start gap-1 text-xs text-slate-400 mt-1">
                    <MapPin className="w-3 h-3 mt-0.5 flex-shrink-0" />
                    <span className="line-clamp-2">{p.endereco}</span>
                  </p>
                </div>
              </div>
              <div className="flex items-center gap-2 mt-3 pt-3 border-t border-slate-100">
                <button
                  onClick={() => openEdit(p)}
                  className="flex-1 flex items-center justify-center gap-1.5 py-2 rounded-lg text-primary-700 hover:bg-primary-50 active:bg-primary-100 text-sm font-medium"
                >
                  <Pencil className="w-4 h-4" /> Editar
                </button>
                {deleteConfirm === p.id ? (
                  <div className="flex gap-1">
                    <button
                      onClick={() => handleDelete(p.id)}
                      className="btn-icon text-white bg-red-600 hover:bg-red-700"
                      aria-label="Confirmar"
                    >
                      <Check className="w-4 h-4" />
                    </button>
                    <button
                      onClick={() => setDeleteConfirm(null)}
                      className="btn-icon text-slate-500 bg-slate-100 hover:bg-slate-200"
                      aria-label="Cancelar"
                    >
                      <X className="w-4 h-4" />
                    </button>
                  </div>
                ) : (
                  <button
                    onClick={() => setDeleteConfirm(p.id)}
                    className="btn-icon text-red-600 hover:bg-red-50"
                    aria-label="Excluir"
                  >
                    <Trash2 className="w-4 h-4" />
                  </button>
                )}
              </div>
            </div>
          ))}
        </div>
      )}

      <Modal
        isOpen={modalOpen}
        onClose={() => setModalOpen(false)}
        title={editing ? 'Editar PGM' : 'Novo PGM'}
      >
        {error && (
          <div className="mb-4 bg-red-50 border border-red-200 rounded-lg px-3 py-2 text-sm text-red-600">
            {error}
          </div>
        )}
        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Nome do grupo *</label>
            <input name="nome_grupo" type="text" value={form.nome_grupo} onChange={handleChange} required className="input-field" placeholder="Ex: PGM Família Santos" />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Líder do PGM *</label>
            <input name="lider_pgm" type="text" value={form.lider_pgm} onChange={handleChange} required className="input-field" placeholder="Nome do líder" />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Endereço *</label>
            <input name="endereco" type="text" value={form.endereco} onChange={handleChange} required className="input-field" placeholder="Rua, número - Bairro" />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Link Google Maps</label>
            <input name="link_maps" type="url" value={form.link_maps} onChange={handleChange} className="input-field" placeholder="https://maps.google.com/..." />
          </div>
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1">Dia da semana *</label>
              <select name="dia_semana" value={form.dia_semana} onChange={handleChange} required className="input-field">
                {diasSemana.map((d) => (
                  <option key={d} value={d}>{d}</option>
                ))}
              </select>
            </div>
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1">Horário *</label>
              <input name="horario" type="time" value={form.horario} onChange={handleChange} required className="input-field" />
            </div>
          </div>
          <label className="flex items-center gap-2 cursor-pointer">
            <input name="ativo" type="checkbox" checked={form.ativo} onChange={handleChange} className="w-4 h-4 accent-primary-700" />
            <span className="text-sm text-slate-700">PGM ativo</span>
          </label>
          <div className="flex gap-3 pt-2">
            <button type="button" onClick={() => setModalOpen(false)} className="btn-secondary flex-1">Cancelar</button>
            <button type="submit" disabled={saving} className="btn-primary flex-1">{saving ? 'Salvando...' : editing ? 'Salvar' : 'Criar'}</button>
          </div>
        </form>
      </Modal>
    </div>
  )
}
