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
    const { titulo, descricao, data_evento, local_evento, imagem_url } = body as {
      titulo?: string
      descricao?: string
      data_evento?: string
      local_evento?: string
      imagem_url?: string
    }

    const [updated] = await query<Agenda>(
      `UPDATE agendas SET
        titulo = COALESCE($1, titulo),
        descricao = COALESCE($2, descricao),
        data_evento = COALESCE($3, data_evento),
        local_evento = COALESCE($4, local_evento),
        imagem_url = COALESCE($5, imagem_url),
        updated_at = NOW()
       WHERE id = $6
       RETURNING *`,
      [
        titulo ?? null,
        descricao ?? null,
        data_evento ?? null,
        local_evento ?? null,
        imagem_url ?? null,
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
