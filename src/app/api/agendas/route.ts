import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query } from '@/lib/db'
import type { Agenda } from '@/types'

export async function GET(request: NextRequest) {
  try {
    const { searchParams } = new URL(request.url)
    const ministerioId = searchParams.get('ministerio_id')
    const futuras = searchParams.get('futuras') !== 'false'

    let sql = `
      SELECT a.*, m.nome AS ministerio_nome
      FROM agendas a
      JOIN ministerios m ON m.id = a.ministerio_id
      WHERE 1=1
    `
    const paramsValues: unknown[] = []
    let idx = 1

    if (ministerioId) {
      sql += ` AND a.ministerio_id = $${idx++}`
      paramsValues.push(ministerioId)
    }

    if (futuras) {
      sql += ` AND a.data_evento >= NOW()`
    }

    sql += ' ORDER BY a.data_evento ASC'

    const agendas = await query<Agenda>(sql, paramsValues)
    return NextResponse.json({ agendas })
  } catch (err) {
    console.error('Erro ao buscar agendas:', err)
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
    const {
      ministerio_id,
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
      ministerio_id?: string
      titulo?: string
      descricao?: string
      data_evento?: string
      local_evento?: string
      imagem_url?: string
      valor?: number | string | null
      vestimenta?: string | null
      o_que_levar?: string | null
      link_inscricao?: string | null
      extras?: { label: string; valor: string }[] | null
    }

    if (!ministerio_id || !titulo || !data_evento) {
      return NextResponse.json(
        { error: 'ministerio_id, titulo e data_evento são obrigatórios' },
        { status: 400 }
      )
    }

    // Verificar permissão: admin pode criar em qualquer ministério; lider apenas no seu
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

    const cleanExtras = Array.isArray(extras)
      ? extras.filter((e) => e && (e.label?.trim() || e.valor?.trim()))
      : null

    const [agenda] = await query<Agenda>(
      `INSERT INTO agendas (
         ministerio_id, titulo, descricao, data_evento, local_evento, imagem_url,
         valor, vestimenta, o_que_levar, link_inscricao, extras
       )
       VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11)
       RETURNING *`,
      [
        ministerio_id,
        titulo,
        descricao || null,
        data_evento,
        local_evento || null,
        imagem_url || null,
        valor === '' || valor === undefined || valor === null ? null : valor,
        vestimenta || null,
        o_que_levar || null,
        link_inscricao || null,
        cleanExtras && cleanExtras.length ? JSON.stringify(cleanExtras) : null,
      ]
    )

    return NextResponse.json({ agenda }, { status: 201 })
  } catch (err) {
    console.error('Erro ao criar agenda:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}
