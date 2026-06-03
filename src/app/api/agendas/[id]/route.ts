import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query, queryOne } from '@/lib/db'
import type { Agenda } from '@/types'

type Params = { params: { id: string } }

async function verificarPermissao(
  session: { sub: string; role: string } | null,
  agenda: Agenda
): Promise<boolean> {
  if (!session) return false
  if (session.role === 'admin_master') return true
  if (session.role === 'lider') {
    const liderMin = await query(
      'SELECT id FROM lideres_ministerios WHERE user_id = $1 AND ministerio_id = $2',
      [session.sub, agenda.ministerio_id]
    )
    return liderMin.length > 0
  }
  return false
}

export async function GET(_request: NextRequest, { params }: Params) {
  try {
    const agenda = await queryOne<Agenda>(
      `SELECT a.*, m.nome AS ministerio_nome
       FROM agendas a
       JOIN ministerios m ON m.id = a.ministerio_id
       WHERE a.id = $1`,
      [params.id]
    )
    if (!agenda) {
      return NextResponse.json({ error: 'Agenda não encontrada' }, { status: 404 })
    }
    return NextResponse.json({ agenda })
  } catch (err) {
    console.error('Erro ao buscar agenda:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}

export async function PUT(request: NextRequest, { params }: Params) {
  try {
    const session = await getSession()
    const agenda = await queryOne<Agenda>('SELECT * FROM agendas WHERE id = $1', [params.id])

    if (!agenda) {
      return NextResponse.json({ error: 'Agenda não encontrada' }, { status: 404 })
    }

    const temPermissao = await verificarPermissao(session, agenda)
    if (!temPermissao) {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const body = await request.json()
    const {
      titulo,
      descricao,
      data_evento,
      local_evento,
      imagem_url,
      valor,
      vestimenta,
      o_que_levar,
      link_inscricao,
      extras,
    } = body as {
      titulo?: string
      descricao?: string | null
      data_evento?: string
      local_evento?: string | null
      imagem_url?: string | null
      valor?: number | string | null
      vestimenta?: string | null
      o_que_levar?: string | null
      link_inscricao?: string | null
      extras?: { label: string; valor: string }[] | null
    }

    const cleanExtras = Array.isArray(extras)
      ? extras.filter((e) => e && (e.label?.trim() || e.valor?.trim()))
      : null

    const [updated] = await query<Agenda>(
      `UPDATE agendas SET
        titulo       = COALESCE($1, titulo),
        descricao    = $2,
        data_evento  = COALESCE($3, data_evento),
        local_evento = $4,
        imagem_url   = $5,
        valor        = $6,
        vestimenta   = $7,
        o_que_levar  = $8,
        link_inscricao = $9,
        extras       = $10,
        updated_at   = NOW()
       WHERE id = $11
       RETURNING *`,
      [
        titulo ?? null,
        descricao ?? null,
        data_evento ?? null,
        local_evento ?? null,
        imagem_url ?? null,
        valor === '' || valor === undefined || valor === null ? null : valor,
        vestimenta ?? null,
        o_que_levar ?? null,
        link_inscricao ?? null,
        cleanExtras && cleanExtras.length ? JSON.stringify(cleanExtras) : null,
        params.id,
      ]
    )

    return NextResponse.json({ agenda: updated })
  } catch (err) {
    console.error('Erro ao atualizar agenda:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}

export async function DELETE(_request: NextRequest, { params }: Params) {
  try {
    const session = await getSession()
    const agenda = await queryOne<Agenda>('SELECT * FROM agendas WHERE id = $1', [params.id])

    if (!agenda) {
      return NextResponse.json({ error: 'Agenda não encontrada' }, { status: 404 })
    }

    const temPermissao = await verificarPermissao(session, agenda)
    if (!temPermissao) {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    await query('DELETE FROM agendas WHERE id = $1', [params.id])

    return NextResponse.json({ message: 'Evento excluído com sucesso' })
  } catch (err) {
    console.error('Erro ao excluir agenda:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}
