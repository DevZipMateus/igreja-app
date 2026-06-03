import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query } from '@/lib/db'
import type { Banner } from '@/types'

export async function GET(request: NextRequest) {
  try {
    const url = new URL(request.url)
    const includeInactive = url.searchParams.get('all') === '1'
    const session = await getSession()
    const isAdmin = session?.role === 'admin_master'

    const sql = includeInactive && isAdmin
      ? 'SELECT * FROM banners ORDER BY ordem ASC, created_at DESC'
      : 'SELECT * FROM banners WHERE ativo = TRUE ORDER BY ordem ASC, created_at DESC'

    const banners = await query<Banner>(sql)
    return NextResponse.json({ banners })
  } catch (err) {
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}

export async function POST(request: NextRequest) {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })

    const body = await request.json()
    const { titulo, descricao, imagem_url, link_url, ordem = 0, ativo = true, data_evento, local_evento, valor, vestimenta, o_que_levar, link_inscricao } = body

    if (!titulo || !imagem_url) return NextResponse.json({ error: 'Título e imagem são obrigatórios' }, { status: 400 })

    const rows = await query<Banner>(
      `INSERT INTO banners (titulo, descricao, imagem_url, link_url, ordem, ativo, data_evento, local_evento, valor, vestimenta, o_que_levar, link_inscricao)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`,
      [titulo, descricao || null, imagem_url, link_url || null, ordem, ativo, data_evento || null, local_evento || null, valor || null, vestimenta || null, o_que_levar || null, link_inscricao || null]
    )

    return NextResponse.json({ banner: rows[0] }, { status: 201 })
  } catch (err) {
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}
