import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query } from '@/lib/db'
import type { HorarioMinisterio } from '@/types'

export async function GET(request: NextRequest) {
  try {
    const { searchParams } = new URL(request.url)
    const ministerioId = searchParams.get('ministerio_id')
    const incluirInativos = searchParams.get('incluir_inativos') === 'true'

    let sql = `SELECT * FROM horarios_ministerios WHERE 1=1`
    const params: any[] = []

    if (ministerioId) {
      sql += ` AND ministerio_id = ?`
      params.push(ministerioId)
    }
    if (!incluirInativos) sql += ` AND ativo = TRUE`

    sql += ` ORDER BY dia_semana, horario ASC`

    const horarios = await query<HorarioMinisterio>(sql, params)
    return NextResponse.json({ horarios })
  } catch (err) {
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}

export async function POST(request: NextRequest) {
  try {
    const session = await getSession()
    if (!session) return NextResponse.json({ error: 'Não autenticado' }, { status: 401 })

    const body = await request.json()
    const { ministerio_id, titulo, dia_semana, horario, local_evento, observacao, ativo } = body

    // Permissão: Admin ou Líder do ministério
    if (session.role !== 'admin_master') {
      const liderMin = await query('SELECT * FROM lideres_ministerios WHERE user_id = ? AND ministerio_id = ?', [session.sub, ministerio_id])
      if (!liderMin.length) return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const rows = await query<HorarioMinisterio>(
      `INSERT INTO horarios_ministerios (ministerio_id, titulo, dia_semana, horario, local_evento, observacao, ativo)
       VALUES (?, ?, ?, ?, ?, ?, COALESCE(?, TRUE))`,
      [ministerio_id, titulo, dia_semana, horario, local_evento || null, observacao || null, ativo ?? null]
    )

    return NextResponse.json({ horario: rows[0] }, { status: 201 })
  } catch (err) {
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}
