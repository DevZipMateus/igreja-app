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
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const body = await request.json()
    const { titulo, descricao, imagem_url, link_url, ordem = 0, ativo = true } = body as {
      titulo?: string
      descricao?: string
      imagem_url?: string
      link_url?: string
      ordem?: number
      ativo?: boolean
    }

    if (!titulo || !imagem_url) {
      return NextResponse.json(
        { error: 'Título e URL da imagem são obrigatórios' },
        { status: 400 }
      )
    }

    const [banner] = await query<Banner>(
      `INSERT INTO banners (titulo, descricao, imagem_url, link_url, ordem, ativo)
       VALUES ($1, $2, $3, $4, $5, $6)
       RETURNING *`,
      [titulo, descricao || null, imagem_url, link_url || null, ordem, ativo]
    )

    return NextResponse.json({ banner }, { status: 201 })
  } catch (err) {
    console.error('Erro ao criar banner:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}
