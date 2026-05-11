import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query } from '@/lib/db'
import type { HorarioMinisterio } from '@/types'

const DIAS_VALIDOS = ['Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo']

export async function GET(request: NextRequest) {
  try {
    const { searchParams } = new URL(request.url)
    const ministerioId = searchParams.get('ministerio_id')
    const incluirInativos = searchParams.get('incluir_inativos') === 'true'

    let sql = `SELECT * FROM horarios_ministerios WHERE 1=1`
    const paramsValues: unknown[] = []
    let idx = 1

    if (ministerioId) {
      sql += ` AND ministerio_id = $${idx++}`
      paramsValues.push(ministerioId)
    }

    if (!incluirInativos) {
      sql += ` AND ativo = TRUE`
    }

    sql += ` ORDER BY
      CASE dia_semana
        WHEN 'Segunda' THEN 1 WHEN 'Terça' THEN 2 WHEN 'Quarta' THEN 3
        WHEN 'Quinta'  THEN 4 WHEN 'Sexta' THEN 5 WHEN 'Sábado' THEN 6
        WHEN 'Domingo' THEN 7 ELSE 8 END,
      horario ASC`

    const horarios = await query<HorarioMinisterio>(sql, paramsValues)
    return NextResponse.json({ horarios })
  } catch (err) {
    console.error('Erro ao buscar horários:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}

export async function POST(request: NextRequest) {
  try {
    const session = await getSession()
    if (!session) {
      return NextResponse.json({ error: 'Não autenticado' }, { status: 401 })
    }

    const body = await request.json()
    const { ministerio_id, titulo, dia_semana, horario, local_evento, observacao, ativo } = body as {
      ministerio_id?: string
      titulo?: string
      dia_semana?: string
      horario?: string
      local_evento?: string | null
      observacao?: string | null
      ativo?: boolean
    }

    if (!ministerio_id || !titulo || !dia_semana || !horario) {
      return NextResponse.json(
        { error: 'ministerio_id, titulo, dia_semana e horario são obrigatórios' },
        { status: 400 }
      )
    }

    if (!DIAS_VALIDOS.includes(dia_semana)) {
      return NextResponse.json({ error: 'dia_semana inválido' }, { status: 400 })
    }

    if (session.role !== 'admin_master') {
      if (session.role === 'lider') {
        const liderMin = await query(
          'SELECT id FROM lideres_ministerios WHERE user_id = $1 AND ministerio_id = $2',
          [session.sub, ministerio_id]
        )
        if (!liderMin.length) {
          return NextResponse.json({ error: 'Acesso negado a este ministério' }, { status: 403 })
        }
      } else {
        return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
      }
    }

    const [horarioCriado] = await query<HorarioMinisterio>(
      `INSERT INTO horarios_ministerios
        (ministerio_id, titulo, dia_semana, horario, local_evento, observacao, ativo)
       VALUES ($1, $2, $3, $4, $5, $6, COALESCE($7, TRUE))
       RETURNING *`,
      [ministerio_id, titulo, dia_semana, horario, local_evento || null, observacao || null, ativo ?? null]
    )

    return NextResponse.json({ horario: horarioCriado }, { status: 201 })
  } catch (err) {
    console.error('Erro ao criar horário:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}
