import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query, queryOne } from '@/lib/db'
import type { PGM } from '@/types'

type Params = { params: { id: string } }

export async function GET(_request: NextRequest, { params }: Params) {
  try {
    const session = await getSession()
    if (!session) {
      return NextResponse.json({ error: 'Acesso restrito a membros' }, { status: 401 })
    }

    const pgm = await queryOne<PGM>(
      `SELECT id, nome_grupo, lider_pgm, endereco, link_maps, dia_semana,
              TO_CHAR(horario, 'HH24:MI') AS horario, ativo
       FROM pgms WHERE id = $1`,
      [params.id]
    )

    if (!pgm) {
      return NextResponse.json({ error: 'PGM não encontrado' }, { status: 404 })
    }

    return NextResponse.json({ pgm })
  } catch (err) {
    console.error('Erro ao buscar PGM:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}

export async function PUT(request: NextRequest, { params }: Params) {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const existing = await queryOne('SELECT id FROM pgms WHERE id = $1', [params.id])
    if (!existing) {
      return NextResponse.json({ error: 'PGM não encontrado' }, { status: 404 })
    }

    const body = await request.json()
    const { nome_grupo, lider_pgm, endereco, link_maps, dia_semana, horario, ativo } = body as {
      nome_grupo?: string
      lider_pgm?: string
      endereco?: string
      link_maps?: string
      dia_semana?: string
      horario?: string
      ativo?: boolean
    }

    const [pgm] = await query<PGM>(
      `UPDATE pgms SET
        nome_grupo = COALESCE($1, nome_grupo),
        lider_pgm = COALESCE($2, lider_pgm),
        endereco = COALESCE($3, endereco),
        link_maps = COALESCE($4, link_maps),
        dia_semana = COALESCE($5, dia_semana),
        horario = COALESCE($6, horario),
        ativo = COALESCE($7, ativo)
       WHERE id = $8
       RETURNING id, nome_grupo, lider_pgm, endereco, link_maps, dia_semana,
                 TO_CHAR(horario, 'HH24:MI') AS horario, ativo`,
      [
        nome_grupo ?? null,
        lider_pgm ?? null,
        endereco ?? null,
        link_maps ?? null,
        dia_semana ?? null,
        horario ?? null,
        ativo ?? null,
        params.id,
      ]
    )

    return NextResponse.json({ pgm })
  } catch (err) {
    console.error('Erro ao atualizar PGM:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}

export async function DELETE(_request: NextRequest, { params }: Params) {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const existing = await queryOne('SELECT id FROM pgms WHERE id = $1', [params.id])
    if (!existing) {
      return NextResponse.json({ error: 'PGM não encontrado' }, { status: 404 })
    }

    await query('DELETE FROM pgms WHERE id = $1', [params.id])

    return NextResponse.json({ message: 'PGM excluído com sucesso' })
  } catch (err) {
    console.error('Erro ao excluir PGM:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}
