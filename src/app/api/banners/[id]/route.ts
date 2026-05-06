import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query, queryOne } from '@/lib/db'
import type { Banner } from '@/types'

type Params = { params: { id: string } }

export async function GET(_request: NextRequest, { params }: Params) {
  try {
    const banner = await queryOne<Banner>(
      'SELECT * FROM banners WHERE id = $1',
      [params.id]
    )
    if (!banner) {
      return NextResponse.json({ error: 'Banner não encontrado' }, { status: 404 })
    }
    return NextResponse.json({ banner })
  } catch (err) {
    console.error('Erro ao buscar banner:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}

export async function PUT(request: NextRequest, { params }: Params) {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const body = await request.json()
    const { titulo, descricao, imagem_url, link_url, ordem, ativo } = body as {
      titulo?: string
      descricao?: string
      imagem_url?: string
      link_url?: string
      ordem?: number
      ativo?: boolean
    }

    const existing = await queryOne<Banner>(
      'SELECT * FROM banners WHERE id = $1',
      [params.id]
    )
    if (!existing) {
      return NextResponse.json({ error: 'Banner não encontrado' }, { status: 404 })
    }

    const [updated] = await query<Banner>(
      `UPDATE banners SET
        titulo = COALESCE($1, titulo),
        descricao = COALESCE($2, descricao),
        imagem_url = COALESCE($3, imagem_url),
        link_url = COALESCE($4, link_url),
        ordem = COALESCE($5, ordem),
        ativo = COALESCE($6, ativo),
        updated_at = NOW()
       WHERE id = $7
       RETURNING *`,
      [
        titulo ?? null,
        descricao ?? null,
        imagem_url ?? null,
        link_url ?? null,
        ordem ?? null,
        ativo ?? null,
        params.id,
      ]
    )

    return NextResponse.json({ banner: updated })
  } catch (err) {
    console.error('Erro ao atualizar banner:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}

export async function DELETE(_request: NextRequest, { params }: Params) {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const existing = await queryOne(
      'SELECT id FROM banners WHERE id = $1',
      [params.id]
    )
    if (!existing) {
      return NextResponse.json({ error: 'Banner não encontrado' }, { status: 404 })
    }

    await query('DELETE FROM banners WHERE id = $1', [params.id])

    return NextResponse.json({ message: 'Banner excluído com sucesso' })
  } catch (err) {
    console.error('Erro ao excluir banner:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}
