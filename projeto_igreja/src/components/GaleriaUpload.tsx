'use client'

import { useState, useRef, DragEvent, ChangeEvent } from 'react'
import Image from 'next/image'
import {
  UploadCloud,
  X,
  Loader2,
  GripVertical,
  ChevronUp,
  ChevronDown,
  Plus,
} from 'lucide-react'

interface Props {
  value: string[]
  onChange: (urls: string[]) => void
  onUploadingChange?: (uploading: boolean) => void
  helperText?: string
}

export default function GaleriaUpload({
  value,
  onChange,
  onUploadingChange,
  helperText,
}: Props) {
  const [dragOver, setDragOver] = useState(false)
  const [uploading, setUploading] = useState(false)
  const [error, setError] = useState('')
  const inputRef = useRef<HTMLInputElement>(null)

  const setUploadingState = (b: boolean) => {
    setUploading(b)
    onUploadingChange?.(b)
  }

  const uploadOne = async (file: File): Promise<string | null> => {
    if (!file.type.startsWith('image/')) {
      setError(`"${file.name}" não é uma imagem`)
      return null
    }
    if (file.size > 8 * 1024 * 1024) {
      setError(`"${file.name}" tem mais de 8MB`)
      return null
    }
    const fd = new FormData()
    fd.append('file', file)
    const res = await fetch('/api/upload', { method: 'POST', body: fd })
    let data: { url?: string; error?: string } = {}
    try {
      data = await res.json()
    } catch {}
    if (!res.ok || !data.url) {
      setError(data.error || `Falha ao enviar "${file.name}"`)
      return null
    }
    return data.url
  }

  const handleFiles = async (files: FileList | File[]) => {
    const arr = Array.from(files)
    if (arr.length === 0) return
    setError('')
    setUploadingState(true)
    try {
      const novas: string[] = []
      for (const f of arr) {
        const url = await uploadOne(f)
        if (url) novas.push(url)
      }
      if (novas.length) onChange([...value, ...novas])
    } finally {
      setUploadingState(false)
    }
  }

  const onDrop = (e: DragEvent<HTMLDivElement>) => {
    e.preventDefault()
    setDragOver(false)
    if (e.dataTransfer.files?.length) handleFiles(e.dataTransfer.files)
  }

  const onSelect = (e: ChangeEvent<HTMLInputElement>) => {
    if (e.target.files?.length) handleFiles(e.target.files)
    e.target.value = ''
  }

  const remover = (idx: number) => {
    onChange(value.filter((_, i) => i !== idx))
  }

  const mover = (idx: number, dir: -1 | 1) => {
    const novo = idx + dir
    if (novo < 0 || novo >= value.length) return
    const arr = [...value]
    ;[arr[idx], arr[novo]] = [arr[novo], arr[idx]]
    onChange(arr)
  }

  return (
    <div>
      <input
        ref={inputRef}
        type="file"
        accept="image/jpeg,image/png,image/webp,image/gif"
        multiple
        onChange={onSelect}
        className="hidden"
      />

      {/* Lista de imagens já adicionadas */}
      {value.length > 0 && (
        <ul className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 mb-3">
          {value.map((url, idx) => (
            <li
              key={url + idx}
              className="relative group rounded-xl overflow-hidden border border-slate-200 bg-slate-50"
            >
              <div className="relative aspect-square">
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img
                  src={url}
                  alt={`Foto ${idx + 1}`}
                  className="w-full h-full object-cover"
                />
              </div>
              {/* Badge ordem */}
              <span className="absolute top-1 left-1 inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-black/60 text-white text-[11px] font-bold backdrop-blur-sm">
                <GripVertical className="w-3 h-3" />
                {idx + 1}
              </span>
              {/* Ações */}
              <div className="absolute top-1 right-1 flex flex-col gap-1">
                <button
                  type="button"
                  onClick={() => remover(idx)}
                  aria-label="Remover"
                  className="w-7 h-7 rounded-md bg-white/90 hover:bg-red-500 hover:text-white text-red-600 flex items-center justify-center shadow"
                >
                  <X className="w-3.5 h-3.5" />
                </button>
              </div>
              <div className="absolute bottom-1 right-1 flex gap-1">
                <button
                  type="button"
                  onClick={() => mover(idx, -1)}
                  disabled={idx === 0}
                  aria-label="Mover para cima"
                  className="w-7 h-7 rounded-md bg-white/90 hover:bg-primary-600 hover:text-white text-slate-700 flex items-center justify-center shadow disabled:opacity-40 disabled:cursor-not-allowed"
                >
                  <ChevronUp className="w-3.5 h-3.5" />
                </button>
                <button
                  type="button"
                  onClick={() => mover(idx, 1)}
                  disabled={idx === value.length - 1}
                  aria-label="Mover para baixo"
                  className="w-7 h-7 rounded-md bg-white/90 hover:bg-primary-600 hover:text-white text-slate-700 flex items-center justify-center shadow disabled:opacity-40 disabled:cursor-not-allowed"
                >
                  <ChevronDown className="w-3.5 h-3.5" />
                </button>
              </div>
            </li>
          ))}
        </ul>
      )}

      {/* Dropzone */}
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
        className={`w-full rounded-xl border-2 border-dashed flex flex-col items-center justify-center text-center px-4 py-8 cursor-pointer transition-all ${
          dragOver
            ? 'border-primary-500 bg-primary-50'
            : 'border-slate-300 bg-slate-50 hover:bg-slate-100 hover:border-slate-400'
        } ${uploading ? 'pointer-events-none opacity-70' : ''}`}
      >
        {uploading ? (
          <>
            <Loader2 className="w-7 h-7 text-primary-600 animate-spin mb-2" />
            <p className="text-sm font-medium text-slate-600">Enviando imagens...</p>
          </>
        ) : (
          <>
            {value.length === 0 ? (
              <UploadCloud className="w-9 h-9 text-slate-400 mb-2" />
            ) : (
              <Plus className="w-7 h-7 text-slate-400 mb-2" />
            )}
            <p className="text-sm font-semibold text-slate-700">
              {value.length === 0 ? 'Arraste imagens aqui' : 'Adicionar mais fotos'}
            </p>
            <p className="text-xs text-slate-500 mt-0.5">
              ou <span className="text-primary-700 underline">clique para escolher</span>
            </p>
            <p className="text-[11px] text-slate-400 mt-2">
              Pode selecionar várias · até 8MB cada · JPG, PNG, WEBP, GIF
            </p>
          </>
        )}
      </div>

      {helperText && !error && (
        <p className="text-xs text-slate-400 mt-2">{helperText}</p>
      )}
      {error && <p className="text-xs text-red-600 mt-2 font-medium">{error}</p>}
    </div>
  )
}
