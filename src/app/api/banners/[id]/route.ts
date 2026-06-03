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
    const {
      titulo,
      descricao,
      imagem_url,
      link_url,
      ordem,
      ativo,
      data_evento,
      local_evento,
      valor,
      vestimenta,
      o_que_levar,
      link_inscricao,
    } = body as Partial<Banner>

    const existing = await queryOne<Banner>(
      'SELECT * FROM banners WHERE id = $1',
      [params.id]
    )
    if (!existing) {
      return NextResponse.json({ error: 'Banner não encontrado' }, { status: 404 })
    }

    const [updated] = await query<Banner>(
      `UPDATE banners SET
        titulo         = COALESCE($1, titulo),
        descricao      = $2,
        imagem_url     = COALESCE($3, imagem_url),
        link_url       = $4,
        ordem          = COALESCE($5, ordem),
        ativo          = COALESCE($6, ativo),
        data_evento    = $7,
        local_evento   = $8,
        valor          = $9,
        vestimenta     = $10,
        o_que_levar    = $11,
        link_inscricao = $12,
        updated_at     = NOW()
       WHERE id = $13
       RETURNING *`,
      [
        titulo ?? null,
        descricao ?? null,
        imagem_url ?? null,
        link_url ?? null,
        ordem ?? null,
        ativo ?? null,
        data_evento ?? null,
        local_evento ?? null,
        valor === '' || valor === undefined || valor === null ? null : valor,
        vestimenta ?? null,
        o_que_levar ?? null,
        link_inscricao ?? null,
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
