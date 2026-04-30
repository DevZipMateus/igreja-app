import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query } from '@/lib/db'
import type { PGM } from '@/types'

export async function GET() {
  try {
    const session = await getSession()
    if (!session) {
      return NextResponse.json({ error: 'Acesso restrito a membros' }, { status: 401 })
    }

    const pgms = await query<PGM>(
      `SELECT id, nome_grupo, lider_pgm, endereco, link_maps, dia_semana,
              TO_CHAR(horario, 'HH24:MI') AS horario, ativo
       FROM pgms
       WHERE ativo = TRUE
       ORDER BY dia_semana, horario ASC`
    )

    return NextResponse.json({ pgms })
  } catch (err) {
    console.error('Erro ao buscar PGMs:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}

export async function POST(request: NextRequest) {
  try {
    const session = await getSession()
    if (!session || !['admin_master', 'lider'].includes(session.role)) {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const body = await request.json()
    const { nome_grupo, lider_pgm, endereco, link_maps, dia_semana, horario, ativo = true } =
      body as {
        nome_grupo?: string
        lider_pgm?: string
        endereco?: string
        link_maps?: string
        dia_semana?: string
        horario?: string
        ativo?: boolean
      }

    if (!nome_grupo || !lider_pgm || !endereco || !dia_semana || !horario) {
      return NextResponse.json(
        { error: 'nome_grupo, lider_pgm, endereco, dia_semana e horario são obrigatórios' },
        { status: 400 }
      )
    }

    const [pgm] = await query<PGM>(
      `INSERT INTO pgms (nome_grupo, lider_pgm, endereco, link_maps, dia_semana, horario, ativo)
       VALUES ($1, $2, $3, $4, $5, $6, $7)
       RETURNING id, nome_grupo, lider_pgm, endereco, link_maps, dia_semana,
                 TO_CHAR(horario, 'HH24:MI') AS horario, ativo`,
      [nome_grupo, lider_pgm, endereco, link_maps || null, dia_semana, horario, ativo]
    )

    return NextResponse.json({ pgm }, { status: 201 })
  } catch (err) {
    console.error('Erro ao criar PGM:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}
