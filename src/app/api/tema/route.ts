import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query } from '@/lib/db'
import { audit, getClientIp, isSameOrigin } from '@/lib/security'
import { getTema, isValidHex } from '@/lib/tema'
import type { TemaVisual } from '@/types'

export const dynamic = 'force-dynamic'
export const revalidate = 0

export async function GET() {
  try {
    const tema = await getTema()
    return NextResponse.json({ tema })
  } catch {
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}

export async function PUT(request: NextRequest) {
  const ip = getClientIp(request)
  try {
    if (!isSameOrigin(request)) {
      return NextResponse.json({ error: 'Requisição inválida' }, { status: 403 })
    }
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const body = (await request.json().catch(() => ({}))) as Partial<TemaVisual>

    const colorFields: (keyof TemaVisual)[] = [
      'bg',
      'header',
      'header_text',
      'primary_color',
      'primary_text',
      'card',
      'border_color',
      'accent',
      'text_color',
      'text_muted',
      'section_text_color',
      'section_bg_color',
    ]

    for (const f of colorFields) {
      const v = body[f]
      if (v !== undefined && v !== null && !isValidHex(String(v))) {
        return NextResponse.json(
          { error: `Cor inválida em "${String(f)}". Use formato #RRGGBB.` },
          { status: 400 }
        )
      }
    }

    if (
      body.nome_igreja !== undefined &&
      body.nome_igreja !== null &&
      String(body.nome_igreja).length > 100
    ) {
      return NextResponse.json(
        { error: 'Nome da igreja muito longo (máx. 100 caracteres)' },
        { status: 400 }
      )
    }

    const [tema] = await query<TemaVisual>(
      `UPDATE tema_visual SET
        bg            = COALESCE($1, bg),
        header        = COALESCE($2, header),
        header_text   = COALESCE($3, header_text),
        primary_color = COALESCE($4, primary_color),
        primary_text  = COALESCE($5, primary_text),
        card          = COALESCE($6, card),
        border_color  = COALESCE($7, border_color),
        accent        = COALESCE($8, accent),
        text_color    = COALESCE($9, text_color),
        text_muted    = COALESCE($10, text_muted),
        logo_url      = $11,
        nome_igreja   = $12,
        exibir_nome   = COALESCE($13, exibir_nome),
        login_bg_url  = $14,
        section_bg_color = $15,
        section_text_color = $16,
        section_bg_url = $17,
        updated_at    = NOW()
       WHERE id = 1
       RETURNING *`,
      [
        body.bg ?? null,
        body.header ?? null,
        body.header_text ?? null,
        body.primary_color ?? null,
        body.primary_text ?? null,
        body.card ?? null,
        body.border_color ?? null,
        body.accent ?? null,
        body.text_color ?? null,
        body.text_muted ?? null,
        body.logo_url ?? null,
        body.nome_igreja ?? null,
        typeof body.exibir_nome === 'boolean' ? body.exibir_nome : null,
        body.login_bg_url ?? null,
        body.section_bg_color ?? null,
        body.section_text_color ?? null,
        body.section_bg_url ?? null,
      ]
    )

    await audit({
      action: 'tema.update',
      user_id: session.sub,
      user_login: session.nome,
      target: '1',
      ip,
    })

    return NextResponse.json({ tema })
  } catch {
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}
