import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query, queryOne } from '@/lib/db'
import type { HorarioMinisterio } from '@/types'

type Params = { params: { id: string } }

const DIAS_VALIDOS = ['Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo']

async function verificarPermissao(
  session: { sub: string; role: string } | null,
  horario: HorarioMinisterio
): Promise<boolean> {
  if (!session) return false
  if (session.role === 'admin_master') return true
  if (session.role === 'lider') {
    const liderMin = await query(
      'SELECT id FROM lideres_ministerios WHERE user_id = $1 AND ministerio_id = $2',
      [session.sub, horario.ministerio_id]
    )
    return liderMin.length > 0
  }
  return false
}

export async function PUT(request: NextRequest, { params }: Params) {
  try {
    const session = await getSession()
    const horario = await queryOne<HorarioMinisterio>(
      'SELECT * FROM horarios_ministerios WHERE id = $1',
      [params.id]
    )
    if (!horario) {
      return NextResponse.json({ error: 'Horário não encontrado' }, { status: 404 })
    }

    if (!(await verificarPermissao(session, horario))) {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const body = await request.json()
    const { titulo, dia_semana, horario: hora, local_evento, observacao, ativo } = body as {
      titulo?: string
      dia_semana?: string
      horario?: string
      local_evento?: string | null
      observacao?: string | null
      ativo?: boolean
    }

    if (dia_semana && !DIAS_VALIDOS.includes(dia_semana)) {
      return NextResponse.json({ error: 'dia_semana inválido' }, { status: 400 })
    }

    const [updated] = await query<HorarioMinisterio>(
      `UPDATE horarios_ministerios SET
        titulo       = COALESCE($1, titulo),
        dia_semana   = COALESCE($2, dia_semana),
        horario      = COALESCE($3, horario),
        local_evento = $4,
        observacao   = $5,
        ativo        = COALESCE($6, ativo),
        updated_at   = NOW()
       WHERE id = $7
       RETURNING *`,
      [
        titulo ?? null,
        dia_semana ?? null,
        hora ?? null,
        local_evento ?? null,
        observacao ?? null,
        ativo ?? null,
        params.id,
      ]
    )

    return NextResponse.json({ horario: updated })
  } catch (err) {
    console.error('Erro ao atualizar horário:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}

export async function DELETE(_request: NextRequest, { params }: Params) {
  try {
    const session = await getSession()
    const horario = await queryOne<HorarioMinisterio>(
      'SELECT * FROM horarios_ministerios WHERE id = $1',
      [params.id]
    )
    if (!horario) {
      return NextResponse.json({ error: 'Horário não encontrado' }, { status: 404 })
    }

    if (!(await verificarPermissao(session, horario))) {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    await query('DELETE FROM horarios_ministerios WHERE id = $1', [params.id])
    return NextResponse.json({ message: 'Horário excluído com sucesso' })
  } catch (err) {
    console.error('Erro ao excluir horário:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}
