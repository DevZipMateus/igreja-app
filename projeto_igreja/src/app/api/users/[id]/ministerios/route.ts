import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query } from '@/lib/db'

type Params = { params: { id: string } }

export async function GET(_request: NextRequest, { params }: Params) {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const ministerios = await query(
      `SELECT lm.id, lm.user_id, lm.ministerio_id, m.nome AS ministerio_nome, lm.created_at
       FROM lideres_ministerios lm
       JOIN ministerios m ON m.id = lm.ministerio_id
       WHERE lm.user_id = $1
       ORDER BY m.nome ASC`,
      [params.id]
    )

    return NextResponse.json({ ministerios })
  } catch (err) {
    console.error('Erro ao buscar ministérios do líder:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}

export async function POST(request: NextRequest, { params }: Params) {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const body = await request.json()
    const { ministerio_id } = body as { ministerio_id?: string }

    if (!ministerio_id) {
      return NextResponse.json({ error: 'ministerio_id é obrigatório' }, { status: 400 })
    }

    const [liderMin] = await query(
      `INSERT INTO lideres_ministerios (user_id, ministerio_id)
       VALUES ($1, $2)
       ON CONFLICT (user_id, ministerio_id) DO NOTHING
       RETURNING *`,
      [params.id, ministerio_id]
    )

    return NextResponse.json({ lider_ministerio: liderMin }, { status: 201 })
  } catch (err) {
    console.error('Erro ao atribuir ministério:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}

export async function DELETE(request: NextRequest, { params }: Params) {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const { searchParams } = new URL(request.url)
    const ministerioId = searchParams.get('ministerio_id')

    if (!ministerioId) {
      return NextResponse.json({ error: 'ministerio_id é obrigatório' }, { status: 400 })
    }

    await query(
      'DELETE FROM lideres_ministerios WHERE user_id = $1 AND ministerio_id = $2',
      [params.id, ministerioId]
    )

    return NextResponse.json({ message: 'Atribuição removida com sucesso' })
  } catch (err) {
    console.error('Erro ao remover atribuição de ministério:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}
