import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query, queryOne } from '@/lib/db'
import type { TemaVisual } from '@/types'

export async function GET() {
  try {
    let tema = await queryOne<TemaVisual>('SELECT * FROM tema_visual WHERE id = 1')
    if (!tema) {
      await query('INSERT IGNORE INTO tema_visual (id, nome_igreja) VALUES (1, "Igreja Batista")')
      tema = await queryOne<TemaVisual>('SELECT * FROM tema_visual WHERE id = 1')
    }
    return NextResponse.json({ tema })
  } catch {
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}

export async function PUT(request: NextRequest) {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })

    const body = await request.json()
    
    await query(
      `UPDATE tema_visual SET
        bg = COALESCE(?, bg), header = COALESCE(?, header), header_text = COALESCE(?, header_text),
        primary_color = COALESCE(?, primary_color), primary_text = COALESCE(?, primary_text),
        card = COALESCE(?, card), border_color = COALESCE(?, border_color), accent = COALESCE(?, accent),
        text_color = COALESCE(?, text_color), text_muted = COALESCE(?, text_muted),
        logo_url = ?, nome_igreja = ?, exibir_nome = COALESCE(?, exibir_nome),
        login_bg_url = ?, login_bg_color = ?, section_bg_color = ?, section_text_color = ?, section_bg_url = ?
       WHERE id = 1`,
      [
        body.bg ?? null, body.header ?? null, body.header_text ?? null, body.primary_color ?? null, body.primary_text ?? null,
        body.card ?? null, body.border_color ?? null, body.accent ?? null, body.text_color ?? null, body.text_muted ?? null,
        body.logo_url ?? null, body.nome_igreja ?? null, typeof body.exibir_nome === 'boolean' ? body.exibir_nome : null,
        body.login_bg_url ?? null, body.login_bg_color ?? null, body.section_bg_color ?? null, body.section_text_color ?? null, body.section_bg_url ?? null
      ]
    )

    const tema = await queryOne<TemaVisual>('SELECT * FROM tema_visual WHERE id = 1')
    return NextResponse.json({ tema })
  } catch {
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}
