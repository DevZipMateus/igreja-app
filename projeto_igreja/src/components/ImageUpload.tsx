'use client'

import { useState, useRef, DragEvent, ChangeEvent } from 'react'
import { UploadCloud, X, Loader2, Image as ImageIcon, Link as LinkIcon } from 'lucide-react'

interface ImageUploadProps {
  value: string
  onChange: (url: string) => void
  label?: string
  aspectRatio?: 'video' | 'square' | 'wide' | 'portrait'
  helperText?: string
  onUploadingChange?: (uploading: boolean) => void
}

const aspectClasses: Record<NonNullable<ImageUploadProps['aspectRatio']>, string> = {
  video: 'aspect-video',
  square: 'aspect-square',
  wide: 'aspect-[21/9]',
  portrait: 'aspect-[3/4]',
}

export default function ImageUpload({
  value,
  onChange,
  label = 'Imagem',
  aspectRatio = 'video',
  helperText,
  onUploadingChange,
}: ImageUploadProps) {
  const [dragOver, setDragOver] = useState(false)
  const [uploading, setUploading] = useState(false)
  const [error, setError] = useState('')
  const [showUrlField, setShowUrlField] = useState(false)
  const inputRef = useRef<HTMLInputElement>(null)

  const setUploadingState = (b: boolean) => {
    setUploading(b)
    onUploadingChange?.(b)
  }

  const handleFile = async (file: File | null | undefined) => {
    if (!file) return
    if (!file.type.startsWith('image/')) {
      setError('Selecione um arquivo de imagem')
      return
    }
    if (file.size > 8 * 1024 * 1024) {
      setError('A imagem deve ter no máximo 8MB')
      return
    }
    setError('')
    setUploadingState(true)
    try {
      const fd = new FormData()
      fd.append('file', file)
      const res = await fetch('/api/upload', { method: 'POST', body: fd })
      let data: { url?: string; error?: string } = {}
      try {
        data = await res.json()
      } catch {
        // resposta sem JSON
      }
      if (!res.ok || !data.url) {
        if (res.status === 401) {
          setError('Sessão expirada. Faça login novamente.')
        } else if (res.status === 403) {
          setError('Sem permissão para enviar imagens.')
        } else {
          setError(data.error || `Erro ${res.status} ao enviar imagem`)
        }
        return
      }
      onChange(data.url)
    } catch (err) {
      console.error('upload erro', err)
      setError('Erro de conexão ao enviar imagem')
    } finally {
      setUploadingState(false)
    }
  }

  const onDrop = (e: DragEvent<HTMLDivElement>) => {
    e.preventDefault()
    setDragOver(false)
    const file = e.dataTransfer.files?.[0]
    handleFile(file)
  }

  const onSelect = (e: ChangeEvent<HTMLInputElement>) => {
    handleFile(e.target.files?.[0])
    e.target.value = ''
  }

  const remove = () => {
    onChange('')
    setError('')
  }

  return (
    <div>
      {label && (
        <label className="block text-sm font-medium text-slate-700 mb-1">{label}</label>
      )}

      <input
        ref={inputRef}
        type="file"
        accept="image/jpeg,image/png,image/webp,image/gif"
        onChange={onSelect}
        className="hidden"
      />

      {value ? (
        <div className="relative group">
          <div className={`${aspectClasses[aspectRatio]} w-full rounded-xl overflow-hidden bg-slate-100 border border-slate-200`}>
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src={value} alt="Pré-visualização" className="w-full h-full object-cover" />
          </div>
          <div className="absolute top-2 right-2 flex gap-2">
            <button
              type="button"
              onClick={() => inputRef.current?.click()}
              className="px-3 py-1.5 bg-white/90 hover:bg-white text-slate-700 rounded-lg text-xs font-medium shadow-md backdrop-blur-sm flex items-center gap-1"
            >
              <UploadCloud className="w-3.5 h-3.5" /> Trocar
            </button>
            <button
              type="button"
              onClick={remove}
              aria-label="Remover imagem"
              className="w-8 h-8 bg-white/90 hover:bg-red-500 hover:text-white text-red-600 rounded-lg flex items-center justify-center shadow-md backdrop-blur-sm"
            >
              <X className="w-4 h-4" />
            </button>
          </div>
        </div>
      ) : (
        <>
          <div
            onDragOver={(e) => {
              e.preventDefault()
              setDragOver(true)
            }}
            onDragLeave={() => setDragOver(false)}
            onDrop={onDrop}
            onClick={() => !uploading && inputRef.current?.click()}
            role="button"
            tabIndex={0}
            onKeyDown={(e) => {
              if ((e.key === 'Enter' || e.key === ' ') && !uploading) inputRef.current?.click()
            }}
            className={`${aspectClasses[aspectRatio]} w-full rounded-xl border-2 border-dashed flex flex-col items-center justify-center text-center px-4 cursor-pointer transition-all ${
              dragOver
                ? 'border-primary-500 bg-primary-50'
                : 'border-slate-300 bg-slate-50 hover:bg-slate-100 hover:border-slate-400'
            } ${uploading ? 'pointer-events-none opacity-70' : ''}`}
          >
            {uploading ? (
              <>
                <Loader2 className="w-8 h-8 text-primary-600 animate-spin mb-2" />
                <p className="text-sm font-medium text-slate-600">Enviando imagem...</p>
              </>
            ) : (
              <>
                <UploadCloud className="w-9 h-9 text-slate-400 mb-2" />
                <p className="text-sm font-semibold text-slate-700">
                  Arraste uma imagem aqui
                </p>
                <p className="text-xs text-slate-500 mt-0.5">
                  ou <span className="text-primary-700 underline">clique para escolher</span>
                </p>
                <p className="text-[11px] text-slate-400 mt-2">
                  PNG, JPG, WEBP ou GIF · até 8MB
                </p>
              </>
            )}
          </div>

          <button
            type="button"
            onClick={() => setShowUrlField((v) => !v)}
            className="mt-2 text-xs text-slate-500 hover:text-primary-700 flex items-center gap-1"
          >
            <LinkIcon className="w-3 h-3" />
            {showUrlField ? 'Ocultar campo de URL' : 'Ou cole uma URL externa'}
          </button>

          {showUrlField && (
            <input
              type="url"
              value={value}
              onChange={(e) => onChange(e.target.value)}
              placeholder="https://..."
              className="input-field mt-2"
            />
          )}
        </>
      )}

      {helperText && !error && (
        <p className="text-xs text-slate-400 mt-2">
          <ImageIcon className="w-3 h-3 inline mr-1" />
          {helperText}
        </p>
      )}
      {error && (
        <p className="text-xs text-red-600 mt-2 font-medium">{error}</p>
      )}
    </div>
  )
}
