'use client'

import { useState, useEffect } from 'react'
import { Database, Download, Upload, Trash2, Clock, CheckCircle2, AlertCircle } from 'lucide-react'

export default function BackupPage() {
  const [backups, setBackups] = useState<string[]>([])
  const [loading, setLoading] = useState(false)
  const [message, setMessage] = useState({ type: '', text: '' })

  const fetchBackups = async () => {
    try {
      const res = await fetch('/api/admin/backup', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'list' })
      })
      const data = await res.json()
      if (data.backups) setBackups(data.backups)
    } catch (error) {
      console.error('Erro ao listar backups', error)
    }
  }

  useEffect(() => {
    fetchBackups()
  }, [])

  const handleBackup = async () => {
    setLoading(true)
    setMessage({ type: '', text: '' })
    try {
      const res = await fetch('/api/admin/backup')
      const data = await res.json()
      if (data.success) {
        setMessage({ type: 'success', text: data.message })
        fetchBackups()
      } else {
        setMessage({ type: 'error', text: data.error })
      }
    } catch (error) {
      setMessage({ type: 'error', text: 'Falha ao conectar com o servidor' })
    } finally {
      setLoading(false)
    }
  }

  const handleRestore = async (fileName: string) => {
    if (!confirm(`Deseja restaurar o backup "${fileName}"? Isso substituirá todos os dados atuais.`)) return
    
    setLoading(true)
    setMessage({ type: '', text: '' })
    try {
      const res = await fetch('/api/admin/backup', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'restore', fileName })
      })
      const data = await res.json()
      if (data.success) {
        setMessage({ type: 'success', text: data.message })
        // Força reload para atualizar os dados em toda a aplicação
        setTimeout(() => window.location.reload(), 1500)
      } else {
        setMessage({ type: 'error', text: data.error })
      }
    } catch (error) {
      setMessage({ type: 'error', text: 'Erro ao restaurar dados' })
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="p-4 sm:p-6 max-w-4xl mx-auto">
      <div className="mb-6">
        <h1 className="section-title flex items-center gap-2">
          <Database className="w-6 h-6 text-primary-700" /> Backup e Segurança
        </h1>
        <p className="text-slate-500 text-sm">
          Exporte seus dados para segurança ou restaure versões anteriores do sistema.
        </p>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
        {/* Ações Rápidas */}
        <div className="md:col-span-1 space-y-4">
          <div className="card p-5">
            <h2 className="font-bold text-slate-800 mb-4 flex items-center gap-2">
              <Download className="w-4 h-4" /> Ações
            </h2>
            <button
              onClick={handleBackup}
              disabled={loading}
              className="btn-primary w-full justify-center gap-2"
            >
              {loading ? 'Processando...' : 'Gerar Novo Backup'}
            </button>
            <p className="text-[10px] text-slate-400 mt-3 text-center">
              Os backups são salvos na pasta `/backups` do servidor.
            </p>
          </div>

          {message.text && (
            <div className={`p-4 rounded-xl flex items-start gap-3 ${
              message.type === 'success' ? 'bg-emerald-50 text-emerald-700 border border-emerald-100' : 'bg-red-50 text-red-700 border border-red-100'
            }`}>
              {message.type === 'success' ? <CheckCircle2 className="w-5 h-5 flex-shrink-0" /> : <AlertCircle className="w-5 h-5 flex-shrink-0" />}
              <span className="text-sm font-medium">{message.text}</span>
            </div>
          )}
        </div>

        {/* Lista de Backups */}
        <div className="md:col-span-2">
          <div className="card overflow-hidden">
            <div className="px-5 py-3.5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
              <h2 className="font-bold text-slate-700 flex items-center gap-2 text-sm">
                <Clock className="w-4 h-4" /> Histórico de Backups
              </h2>
              <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                {backups.length} arquivos
              </span>
            </div>

            <div className="divide-y divide-slate-100 max-h-[500px] overflow-y-auto">
              {backups.length === 0 ? (
                <div className="p-8 text-center text-slate-400">
                  <Database className="w-10 h-10 mx-auto mb-2 opacity-20" />
                  <p className="text-sm">Nenhum backup encontrado</p>
                </div>
              ) : (
                backups.map((file) => (
                  <div key={file} className="p-4 flex items-center justify-between hover:bg-slate-50 transition-colors">
                    <div className="min-w-0">
                      <p className="text-sm font-medium text-slate-700 truncate">{file}</p>
                      <p className="text-[10px] text-slate-400">
                        {file.split('_')[1]?.split('-').slice(0,3).join('/')} às {file.split('_')[1]?.split('-').slice(3,5).join(':')}
                      </p>
                    </div>
                    <div className="flex items-center gap-2">
                      <button
                        onClick={() => handleRestore(file)}
                        disabled={loading}
                        className="p-2 text-primary-600 hover:bg-primary-50 rounded-lg transition-colors"
                        title="Restaurar este backup"
                      >
                        <Upload className="w-4 h-4" />
                      </button>
                    </div>
                  </div>
                ))
              )}
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}
