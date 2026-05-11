import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query } from '@/lib/db'
import { audit, getClientIp, isSameOrigin } from '@/lib/security'
import type { Banner } from '@/types'

export async function GET(request: NextRequest) {
  try {
    const url = new URL(request.url)
    const includeInactive = url.searchParams.get('all') === '1'

    const session = await getSession()
    const isAdmin = session?.role === 'admin_master'

    const sql =
      includeInactive && isAdmin
        ? 'SELECT * FROM banners ORDER BY ordem ASC, created_at DESC'
        : 'SELECT * FROM banners WHERE ativo = TRUE ORDER BY ordem ASC, created_at DESC'

    const banners = await query<Banner>(sql)
    return NextResponse.json({ banners })
  } catch (err) {
    console.error('Erro ao buscar banners:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}

export async function POST(request: NextRequest) {
  const ip = getClientIp(request)
  try {
    if (!isSameOrigin(request)) {
      return NextResponse.json({ error: 'Requisição inválida' }, { status: 403 })
    }
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const body = await request.json()
    const {
      titulo,
      descricao,
      imagem_url,
      link_url,
      ordem = 0,
      ativo = true,
      data_evento,
      local_evento,
      valor,
      vestimenta,
      o_que_levar,
      link_inscricao,
    } = body as Partial<Banner>

    if (!titulo || !imagem_url) {
      return NextResponse.json(
        { error: 'Título e imagem são obrigatórios' },
        { status: 400 }
      )
    }

    const [banner] = await query<Banner>(
      `INSERT INTO banners (
         titulo, descricao, imagem_url, link_url, ordem, ativo,
         data_evento, local_evento, valor, vestimenta, o_que_levar, link_inscricao
       )
       VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, $12)
       RETURNING *`,
      [
        titulo,
        descricao || null,
        imagem_url,
        link_url || null,
        ordem,
        ativo,
        data_evento || null,
        local_evento || null,
        valor === '' || valor === undefined || valor === null ? null : valor,
        vestimenta || null,
        o_que_levar || null,
        link_inscricao || null,
      ]
    )

    await audit({
      action: 'banner.create',
      user_id: session.sub,
      user_login: session.nome,
      target: banner.id,
      meta: { titulo },
      ip,
    })

    return NextResponse.json({ banner }, { status: 201 })
  } catch (err) {
    console.error('Erro ao criar banner:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}
