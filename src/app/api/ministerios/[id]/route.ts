import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query, queryOne } from '@/lib/db'
import type { Ministerio } from '@/types'

type Params = { params: { id: string } }

export async function GET(_request: NextRequest, { params }: Params) {
  try {
    const ministerio = await queryOne<Ministerio>(
      'SELECT * FROM ministerios WHERE id = $1',
      [params.id]
    )
    if (!ministerio) {
      return NextResponse.json({ error: 'Ministério não encontrado' }, { status: 404 })
    }
    return NextResponse.json({ ministerio })
  } catch (err) {
    console.error('Erro ao buscar ministério:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}

export async function PUT(request: NextRequest, { params }: Params) {
  try {
    const session = await getSession()
    if (!session) {
      return NextResponse.json({ error: 'Não autenticado' }, { status: 401 })
    }

    // Verificar se é admin ou líder do ministério
    if (session.role !== 'admin_master') {
      if (session.role === 'lider') {
        const liderMinisterio = await queryOne(
          'SELECT id FROM lideres_ministerios WHERE user_id = $1 AND ministerio_id = $2',
          [session.sub, params.id]
        )
        if (!liderMinisterio) {
          return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
        }
      } else {
        return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
      }
    }

    const body = await request.json()
    const { nome, descricao, slug, imagem_capa, ativo } = body as {
      nome?: string
      descricao?: string
      slug?: string
      imagem_capa?: string
      ativo?: boolean
    }

    const existing = await queryOne<Ministerio>(
      'SELECT * FROM ministerios WHERE id = $1',
      [params.id]
    )
    if (!existing) {
      return NextResponse.json({ error: 'Ministério não encontrado' }, { status: 404 })
    }

    const [updated] = await query<Ministerio>(
      `UPDATE ministerios SET
        nome = COALESCE($1, nome),
        descricao = COALESCE($2, descricao),
        slug = COALESCE($3, slug),
        imagem_capa = COALESCE($4, imagem_capa),
        ativo = COALESCE($5, ativo),
        updated_at = NOW()
       WHERE id = $6
       RETURNING *`,
      [nome ?? null, descricao ?? null, slug ?? null, imagem_capa ?? null, ativo ?? null, params.id]
    )

    return NextResponse.json({ ministerio: updated })
  } catch (err) {
    console.error('Erro ao atualizar ministério:', err)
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
      'SELECT id FROM ministerios WHERE id = $1',
      [params.id]
    )
    if (!existing) {
      return NextResponse.json({ error: 'Ministério não encontrado' }, { status: 404 })
    }

    await query('DELETE FROM ministerios WHERE id = $1', [params.id])

    return NextResponse.json({ message: 'Ministério excluído com sucesso' })
  } catch (err) {
    console.error('Erro ao excluir ministério:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}
