'use client'

import { useEffect, useState } from 'react'
import {
  Plus,
  Pencil,
  Trash2,
  X,
  Check,
  Calendar,
  Clock,
  MapPin,
} from 'lucide-react'
import { format } from 'date-fns'
import { ptBR } from 'date-fns/locale'
import Modal from '@/components/Modal'
import ImageUpload from '@/components/ImageUpload'
import type { Ministerio, Agenda, HorarioMinisterio, ExtraField } from '@/types'

const DIAS = ['Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo']

interface AgendaForm {
  titulo: string
  descricao: string
  data_evento: string
  local_evento: string
  imagem_url: string
  valor: string
  vestimenta: string
  o_que_levar: string
  link_inscricao: string
  extras: ExtraField[]
}

const emptyAgenda: AgendaForm = {
  titulo: '',
  descricao: '',
  data_evento: '',
  local_evento: '',
  imagem_url: '',
  valor: '',
  vestimenta: '',
  o_que_levar: '',
  link_inscricao: '',
  extras: [],
}

interface HorarioForm {
  titulo: string
  dia_semana: string
  horario: string
  local_evento: string
  observacao: string
}

const emptyHorario: HorarioForm = {
  titulo: '',
  dia_semana: 'Domingo',
  horario: '19:00',
  local_evento: '',
  observacao: '',
}

interface Props {
  ministerio: Ministerio
  agendas: Agenda[]
}

export default function LiderMinisterioSection({ ministerio, agendas: initialAgendas }: Props) {
  const [tab, setTab] = useState<'eventos' | 'horarios'>('eventos')

  // Agendas (eventos)
  const [agendas, setAgendas] = useState<Agenda[]>(initialAgendas)
  const [agendaModalOpen, setAgendaModalOpen] = useState(false)
  const [editingAgenda, setEditingAgenda] = useState<Agenda | null>(null)
  const [agendaForm, setAgendaForm] = useState<AgendaForm>(emptyAgenda)
  const [savingAgenda, setSavingAgenda] = useState(false)
  const [uploadingAgenda, setUploadingAgenda] = useState(false)
  const [deleteAgendaId, setDeleteAgendaId] = useState<string | null>(null)
  const [errorAgenda, setErrorAgenda] = useState('')

  // Horários
  const [horarios, setHorarios] = useState<HorarioMinisterio[]>([])
  const [horarioModalOpen, setHorarioModalOpen] = useState(false)
  const [editingHorario, setEditingHorario] = useState<HorarioMinisterio | null>(null)
  const [horarioForm, setHorarioForm] = useState<HorarioForm>(emptyHorario)
  const [savingHorario, setSavingHorario] = useState(false)
  const [deleteHorarioId, setDeleteHorarioId] = useState<string | null>(null)
  const [errorHorario, setErrorHorario] = useState('')

  useEffect(() => {
    fetchHorarios()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  // ====== Agendas ======
  const fetchAgendas = async () => {
    const res = await fetch(`/api/agendas?ministerio_id=${ministerio.id}&futuras=false`)
    const data = await res.json()
    setAgendas(data.agendas || [])
  }

  const openCreateAgenda = () => {
    setEditingAgenda(null)
    setAgendaForm(emptyAgenda)
    setErrorAgenda('')
    setAgendaModalOpen(true)
  }

  const openEditAgenda = (a: Agenda) => {
    setEditingAgenda(a)
    setAgendaForm({
      titulo: a.titulo,
      descricao: a.descricao || '',
      data_evento: a.data_evento ? a.data_evento.slice(0, 16) : '',
      local_evento: a.local_evento || '',
      imagem_url: a.imagem_url || '',
      valor: a.valor === null || a.valor === undefined ? '' : String(a.valor),
      vestimenta: a.vestimenta || '',
      o_que_levar: a.o_que_levar || '',
      link_inscricao: a.link_inscricao || '',
      extras: Array.isArray(a.extras) ? a.extras : [],
    })
    setErrorAgenda('')
    setAgendaModalOpen(true)
  }

  const handleAgendaChange = (
    e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>
  ) => {
    const { name, value } = e.target
    setAgendaForm((p) => ({ ...p, [name]: value }))
  }

  const updateExtra = (idx: number, field: 'label' | 'valor', val: string) => {
    setAgendaForm((p) => {
      const next = [...p.extras]
      next[idx] = { ...next[idx], [field]: val }
      return { ...p, extras: next }
    })
  }
  const addExtra = () => {
    setAgendaForm((p) => ({ ...p, extras: [...p.extras, { label: '', valor: '' }] }))
  }
  const removeExtra = (idx: number) => {
    setAgendaForm((p) => ({ ...p, extras: p.extras.filter((_, i) => i !== idx) }))
  }

  const submitAgenda = async (e: React.FormEvent) => {
    e.preventDefault()
    setSavingAgenda(true)
    setErrorAgenda('')

    try {
      const url = editingAgenda ? `/api/agendas/${editingAgenda.id}` : '/api/agendas'
      const method = editingAgenda ? 'PUT' : 'POST'
      const payload = {
        ...agendaForm,
        ministerio_id: ministerio.id,
        imagem_url: agendaForm.imagem_url || null,
        valor: agendaForm.valor === '' ? null : Number(agendaForm.valor),
        vestimenta: agendaForm.vestimenta || null,
        o_que_levar: agendaForm.o_que_levar || null,
        link_inscricao: agendaForm.link_inscricao || null,
        extras: agendaForm.extras.filter((x) => x.label.trim() || x.valor.trim()),
      }
      const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      })
      const data = await res.json()
      if (!res.ok) {
        setErrorAgenda(data.error || 'Erro ao salvar')
        return
      }
      await fetchAgendas()
      setAgendaModalOpen(false)
    } finally {
      setSavingAgenda(false)
    }
  }

  const deleteAgenda = async (id: string) => {
    const res = await fetch(`/api/agendas/${id}`, { method: 'DELETE' })
    if (res.ok) {
      await fetchAgendas()
      setDeleteAgendaId(null)
    }
  }

  // ====== Horários ======
  const fetchHorarios = async () => {
    const res = await fetch(
      `/api/horarios?ministerio_id=${ministerio.id}&incluir_inativos=true`
    )
    const data = await res.json()
    setHorarios(data.horarios || [])
  }

  const openCreateHorario = () => {
    setEditingHorario(null)
    setHorarioForm(emptyHorario)
    setErrorHorario('')
    setHorarioModalOpen(true)
  }

  const openEditHorario = (h: HorarioMinisterio) => {
    setEditingHorario(h)
    setHorarioForm({
      titulo: h.titulo,
      dia_semana: h.dia_semana,
      horario: h.horario.slice(0, 5),
      local_evento: h.local_evento || '',
      observacao: h.observacao || '',
    })
    setErrorHorario('')
    setHorarioModalOpen(true)
  }

  const handleHorarioChange = (
    e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>
  ) => {
    const { name, value } = e.target
    setHorarioForm((p) => ({ ...p, [name]: value }))
  }

  const submitHorario = async (e: React.FormEvent) => {
    e.preventDefault()
    setSavingHorario(true)
    setErrorHorario('')

    try {
      const url = editingHorario ? `/api/horarios/${editingHorario.id}` : '/api/horarios'
      const method = editingHorario ? 'PUT' : 'POST'
      const payload = {
        ...horarioForm,
        ministerio_id: ministerio.id,
        local_evento: horarioForm.local_evento || null,
        observacao: horarioForm.observacao || null,
      }
      const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      })
      const data = await res.json()
      if (!res.ok) {
        setErrorHorario(data.error || 'Erro ao salvar')
        return
      }
      await fetchHorarios()
      setHorarioModalOpen(false)
    } finally {
      setSavingHorario(false)
    }
  }

  const deleteHorario = async (id: string) => {
    const res = await fetch(`/api/horarios/${id}`, { method: 'DELETE' })
    if (res.ok) {
      await fetchHorarios()
      setDeleteHorarioId(null)
    }
  }

  return (
    <div className="card overflow-hidden">
      <div className="bg-primary-700 px-4 sm:px-5 py-3 sm:py-4 flex items-center justify-between">
        <h2 className="font-bold text-white text-base sm:text-lg truncate">
          {ministerio.nome}
        </h2>
      </div>

      {/* Tabs */}
      <div className="flex border-b border-slate-100 bg-slate-50">
        <button
          onClick={() => setTab('eventos')}
          className={`flex-1 py-3 text-sm font-semibold transition-colors ${
            tab === 'eventos'
              ? 'text-primary-700 border-b-2 border-primary-700 bg-white'
              : 'text-slate-500 hover:text-slate-700'
          }`}
        >
          <Calendar className="w-4 h-4 inline mr-1.5 -mt-0.5" />
          Eventos
        </button>
        <button
          onClick={() => setTab('horarios')}
          className={`flex-1 py-3 text-sm font-semibold transition-colors ${
            tab === 'horarios'
              ? 'text-primary-700 border-b-2 border-primary-700 bg-white'
              : 'text-slate-500 hover:text-slate-700'
          }`}
        >
          <Clock className="w-4 h-4 inline mr-1.5 -mt-0.5" />
          Horários fixos
        </button>
      </div>

      {/* ====== Tab Eventos ====== */}
      {tab === 'eventos' && (
        <div>
          <div className="px-3 sm:px-5 py-3 bg-white border-b border-slate-100 flex justify-end">
            <button onClick={openCreateAgenda} className="btn-gold text-sm py-2">
              <Plus className="w-4 h-4" />
              Novo evento
            </button>
          </div>
          <div className="divide-y divide-slate-50">
            {agendas.length === 0 ? (
              <div className="px-4 sm:px-5 py-8 text-center text-slate-400 text-sm">
                Nenhum evento cadastrado para este ministério
              </div>
            ) : (
              agendas.map((a) => (
                <div
                  key={a.id}
                  className="px-3 sm:px-5 py-3 sm:py-4 flex items-start justify-between gap-2 sm:gap-4 hover:bg-slate-50"
                >
                  <div className="flex-1 min-w-0">
                    <p className="font-semibold text-slate-800 truncate">{a.titulo}</p>
                    <div className="flex flex-wrap gap-3 mt-1 text-xs text-slate-500">
                      <span className="flex items-center gap-1">
                        <Calendar className="w-3.5 h-3.5" />
                        {format(new Date(a.data_evento), "d 'de' MMM 'de' yyyy • HH:mm", {
                          locale: ptBR,
                        })}
                      </span>
                      {a.local_evento && (
                        <span className="flex items-center gap-1">
                          <MapPin className="w-3.5 h-3.5" />
                          {a.local_evento}
                        </span>
                      )}
                      {a.valor !== null && a.valor !== undefined && (
                        <span className="flex items-center gap-1 font-medium text-emerald-700">
                          {Number(a.valor) === 0
                            ? 'Gratuito'
                            : Number(a.valor).toLocaleString('pt-BR', {
                                style: 'currency',
                                currency: 'BRL',
                              })}
                        </span>
                      )}
                    </div>
                  </div>
                  <div className="flex gap-1 flex-shrink-0">
                    <button
                      onClick={() => openEditAgenda(a)}
                      className="p-2 rounded text-slate-400 hover:text-primary-600 hover:bg-primary-50"
                    >
                      <Pencil className="w-4 h-4" />
                    </button>
                    {deleteAgendaId === a.id ? (
                      <div className="flex gap-1">
                        <button
                          onClick={() => deleteAgenda(a.id)}
                          className="p-2 rounded text-red-600 hover:bg-red-50"
                        >
                          <Check className="w-4 h-4" />
                        </button>
                        <button
                          onClick={() => setDeleteAgendaId(null)}
                          className="p-2 rounded text-slate-400 hover:bg-slate-100"
                        >
                          <X className="w-4 h-4" />
                        </button>
                      </div>
                    ) : (
                      <button
                        onClick={() => setDeleteAgendaId(a.id)}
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
        </div>
      )}

      {/* ====== Tab Horários ====== */}
      {tab === 'horarios' && (
        <div>
          <div className="px-3 sm:px-5 py-3 bg-white border-b border-slate-100 flex justify-end">
            <button onClick={openCreateHorario} className="btn-gold text-sm py-2">
              <Plus className="w-4 h-4" />
              Novo horário
            </button>
          </div>
          <div className="divide-y divide-slate-50">
            {horarios.length === 0 ? (
              <div className="px-4 sm:px-5 py-8 text-center text-slate-400 text-sm">
                Nenhum horário fixo cadastrado para este ministério
              </div>
            ) : (
              horarios.map((h) => (
                <div
                  key={h.id}
                  className="px-3 sm:px-5 py-3 sm:py-4 flex items-start justify-between gap-2 sm:gap-4 hover:bg-slate-50"
                >
                  <div className="flex-1 min-w-0">
                    <p className="font-semibold text-slate-800 truncate">{h.titulo}</p>
                    <div className="flex flex-wrap gap-3 mt-1 text-xs text-slate-500">
                      <span className="flex items-center gap-1">
                        <Clock className="w-3.5 h-3.5" />
                        Toda {h.dia_semana.toLowerCase()}, {h.horario.slice(0, 5)}
                      </span>
                      {h.local_evento && (
                        <span className="flex items-center gap-1">
                          <MapPin className="w-3.5 h-3.5" />
                          {h.local_evento}
                        </span>
                      )}
                      {!h.ativo && (
                        <span className="badge bg-slate-100 text-slate-500">Inativo</span>
                      )}
                    </div>
                    {h.observacao && (
                      <p className="text-sm text-slate-500 mt-1 line-clamp-1">{h.observacao}</p>
                    )}
                  </div>
                  <div className="flex gap-1 flex-shrink-0">
                    <button
                      onClick={() => openEditHorario(h)}
                      className="p-2 rounded text-slate-400 hover:text-primary-600 hover:bg-primary-50"
                    >
                      <Pencil className="w-4 h-4" />
                    </button>
                    {deleteHorarioId === h.id ? (
                      <div className="flex gap-1">
                        <button
                          onClick={() => deleteHorario(h.id)}
                          className="p-2 rounded text-red-600 hover:bg-red-50"
                        >
                          <Check className="w-4 h-4" />
                        </button>
                        <button
                          onClick={() => setDeleteHorarioId(null)}
                          className="p-2 rounded text-slate-400 hover:bg-slate-100"
                        >
                          <X className="w-4 h-4" />
                        </button>
                      </div>
                    ) : (
                      <button
                        onClick={() => setDeleteHorarioId(h.id)}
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
        </div>
      )}

      {/* ====== Modal Evento ====== */}
      <Modal
        isOpen={agendaModalOpen}
        onClose={() => setAgendaModalOpen(false)}
        title={editingAgenda ? 'Editar evento' : 'Novo evento'}
        size="lg"
      >
        {errorAgenda && (
          <div className="mb-4 bg-red-50 border border-red-200 rounded-lg px-3 py-2 text-sm text-red-600">
            {errorAgenda}
          </div>
        )}
        <form onSubmit={submitAgenda} className="space-y-4">
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Título *</label>
            <input
              name="titulo"
              type="text"
              value={agendaForm.titulo}
              onChange={handleAgendaChange}
              required
              className="input-field"
              placeholder="Ex: Festa das Cores dos Adoles"
            />
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1">
                Data e hora *
              </label>
              <input
                name="data_evento"
                type="datetime-local"
                value={agendaForm.data_evento}
                onChange={handleAgendaChange}
                required
                className="input-field"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1">
                Valor (R$){' '}
                <span className="text-slate-400 font-normal">— vazio = não informar</span>
              </label>
              <input
                name="valor"
                type="number"
                step="0.01"
                min="0"
                value={agendaForm.valor}
                onChange={handleAgendaChange}
                className="input-field"
                placeholder="0 = gratuito"
              />
            </div>
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Local</label>
            <input
              name="local_evento"
              type="text"
              value={agendaForm.local_evento}
              onChange={handleAgendaChange}
              className="input-field"
              placeholder="Ex: Salão Principal"
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">
              Vestimenta / roupa apropriada
            </label>
            <input
              name="vestimenta"
              type="text"
              value={agendaForm.vestimenta}
              onChange={handleAgendaChange}
              className="input-field"
              placeholder="Ex: Roupa branca, esporte fino..."
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">O que levar</label>
            <input
              name="o_que_levar"
              type="text"
              value={agendaForm.o_que_levar}
              onChange={handleAgendaChange}
              className="input-field"
              placeholder="Ex: Bíblia, água, lanche compartilhado..."
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">
              Link de Inscrição (Google Forms, Sympla, etc)
            </label>
            <input
              name="link_inscricao"
              type="url"
              value={agendaForm.link_inscricao}
              onChange={handleAgendaChange}
              className="input-field"
              placeholder="Ex: https://forms.gle/..."
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Descrição</label>
            <textarea
              name="descricao"
              value={agendaForm.descricao}
              onChange={handleAgendaChange}
              rows={3}
              className="input-field resize-none"
              placeholder="Detalhes do evento, programação..."
            />
          </div>
          <ImageUpload
            label="Imagem do evento (opcional)"
            value={agendaForm.imagem_url}
            onChange={(url) => setAgendaForm((p) => ({ ...p, imagem_url: url }))}
            onUploadingChange={setUploadingAgenda}
            aspectRatio="video"
            helperText="Aparece em destaque no modal de detalhes"
          />

          {/* Campos extras */}
          <div className="border-t border-slate-100 pt-4">
            <div className="flex items-center justify-between mb-2">
              <label className="text-sm font-medium text-slate-700">
                Campos personalizados
              </label>
              <button
                type="button"
                onClick={addExtra}
                className="text-xs font-semibold text-primary-700 hover:text-primary-800 flex items-center gap-1"
              >
                <Plus className="w-3.5 h-3.5" />
                Adicionar campo
              </button>
            </div>
            <p className="text-xs text-slate-500 mb-3">
              Adicione informações livres como faixa etária, inscrições, contato responsável...
            </p>
            <div className="space-y-2">
              {agendaForm.extras.length === 0 && (
                <p className="text-xs text-slate-400 italic">Nenhum campo extra ainda.</p>
              )}
              {agendaForm.extras.map((ex, idx) => (
                <div key={idx} className="flex gap-2">
                  <input
                    type="text"
                    placeholder="Nome do campo (ex: Idade)"
                    value={ex.label}
                    onChange={(e) => updateExtra(idx, 'label', e.target.value)}
                    className="input-field flex-1"
                  />
                  <input
                    type="text"
                    placeholder="Valor (ex: 12 a 17 anos)"
                    value={ex.valor}
                    onChange={(e) => updateExtra(idx, 'valor', e.target.value)}
                    className="input-field flex-[1.4]"
                  />
                  <button
                    type="button"
                    onClick={() => removeExtra(idx)}
                    className="p-2 rounded text-slate-400 hover:text-red-600 hover:bg-red-50 flex-shrink-0"
                  >
                    <Trash2 className="w-4 h-4" />
                  </button>
                </div>
              ))}
            </div>
          </div>

          <div className="flex gap-3 pt-2">
            <button
              type="button"
              onClick={() => setAgendaModalOpen(false)}
              className="btn-secondary flex-1"
            >
              Cancelar
            </button>
            <button
              type="submit"
              disabled={savingAgenda || uploadingAgenda}
              className="btn-primary flex-1"
            >
              {uploadingAgenda
                ? 'Aguarde a imagem...'
                : savingAgenda
                ? 'Salvando...'
                : editingAgenda
                ? 'Salvar'
                : 'Criar evento'}
            </button>
          </div>
        </form>
      </Modal>

      {/* ====== Modal Horário ====== */}
      <Modal
        isOpen={horarioModalOpen}
        onClose={() => setHorarioModalOpen(false)}
        title={editingHorario ? 'Editar horário fixo' : 'Novo horário fixo'}
      >
        {errorHorario && (
          <div className="mb-4 bg-red-50 border border-red-200 rounded-lg px-3 py-2 text-sm text-red-600">
            {errorHorario}
          </div>
        )}
        <form onSubmit={submitHorario} className="space-y-4">
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Título *</label>
            <input
              name="titulo"
              type="text"
              value={horarioForm.titulo}
              onChange={handleHorarioChange}
              required
              className="input-field"
              placeholder="Ex: Culto de Jovens"
            />
          </div>
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1">
                Dia da semana *
              </label>
              <select
                name="dia_semana"
                value={horarioForm.dia_semana}
                onChange={handleHorarioChange}
                required
                className="input-field"
              >
                {DIAS.map((d) => (
                  <option key={d} value={d}>
                    {d}
                  </option>
                ))}
              </select>
            </div>
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-1">Horário *</label>
              <input
                name="horario"
                type="time"
                value={horarioForm.horario}
                onChange={handleHorarioChange}
                required
                className="input-field"
              />
            </div>
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Local</label>
            <input
              name="local_evento"
              type="text"
              value={horarioForm.local_evento}
              onChange={handleHorarioChange}
              className="input-field"
              placeholder="Ex: Templo principal"
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-slate-700 mb-1">Observação</label>
            <textarea
              name="observacao"
              value={horarioForm.observacao}
              onChange={handleHorarioChange}
              rows={2}
              className="input-field resize-none"
              placeholder="Detalhes opcionais..."
            />
          </div>
          <div className="flex gap-3 pt-2">
            <button
              type="button"
              onClick={() => setHorarioModalOpen(false)}
              className="btn-secondary flex-1"
            >
              Cancelar
            </button>
            <button type="submit" disabled={savingHorario} className="btn-primary flex-1">
              {savingHorario ? 'Salvando...' : editingHorario ? 'Salvar' : 'Criar horário'}
            </button>
          </div>
        </form>
      </Modal>
    </div>
  )
}
