import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query } from '@/lib/db'
import type { Ministerio } from '@/types'

export async function GET() {
  try {
    const ministerios = await query<Ministerio>(
      'SELECT * FROM ministerios WHERE ativo = TRUE ORDER BY nome ASC'
    )
    return NextResponse.json({ ministerios })
  } catch (err) {
    console.error('Erro ao buscar ministérios:', err)
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}

export async function POST(request: NextRequest) {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const body = await request.json()
    const { nome, descricao, slug, imagem_capa, ativo = true } = body

    if (!nome || !slug) {
      return NextResponse.json({ error: 'Nome e slug são obrigatórios' }, { status: 400 })
    }

    const slugFormatado = slug.toLowerCase().replace(/\s+/g, '-').replace(/[^a-z0-9-]/g, '')

    // MySQL INSERT: db.ts recupera o objeto completo automaticamente
    const rows = await query<Ministerio>(
      `INSERT INTO ministerios (nome, descricao, slug, imagem_capa, ativo)
       VALUES (?, ?, ?, ?, ?)`,
      [nome, descricao || null, slugFormatado, imagem_capa || null, ativo]
    )

    const ministerio = rows[0]
    return NextResponse.json({ ministerio }, { status: 201 })
  } catch (err: any) {
    if (err.errno === 1062) {
      return NextResponse.json({ error: 'Slug já está em uso' }, { status: 409 })
    }
    console.error('Erro ao criar ministério:', err)
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}
