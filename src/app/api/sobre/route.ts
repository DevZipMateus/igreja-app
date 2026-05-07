import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query, queryOne } from '@/lib/db'
import { audit, getClientIp, isSameOrigin } from '@/lib/security'
import type { PaginaSobre } from '@/types'

export async function GET() {
  try {
    let pagina = await queryOne<PaginaSobre>('SELECT * FROM pagina_sobre WHERE id = 1')
    if (!pagina) {
      const [novo] = await query<PaginaSobre>(
        `INSERT INTO pagina_sobre (id, titulo) VALUES (1, 'Sobre a Igreja')
         ON CONFLICT (id) DO NOTHING RETURNING *`
      )
      pagina = novo || (await queryOne<PaginaSobre>('SELECT * FROM pagina_sobre WHERE id = 1'))
    }
    return NextResponse.json({ pagina })
  } catch (err) {
    console.error('Erro ao buscar pagina_sobre:', err)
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

    const body = await request.json().catch(() => ({}))
    const {
      titulo,
      subtitulo,
      historia,
      missao,
      visao,
      valores,
      endereco,
      telefone,
      email,
      instagram,
      facebook,
      youtube,
      imagem_url,
      galeria,
    } = body as Partial<PaginaSobre>

    const galeriaArray = Array.isArray(galeria)
      ? galeria.filter((u) => typeof u === 'string' && u.trim().length > 0)
      : null

    const [pagina] = await query<PaginaSobre>(
      `UPDATE pagina_sobre SET
        titulo = COALESCE($1, titulo),
        subtitulo = $2,
        historia = $3,
        missao = $4,
        visao = $5,
        valores = $6,
        endereco = $7,
        telefone = $8,
        email = $9,
        instagram = $10,
        facebook = $11,
        youtube = $12,
        imagem_url = $13,
        galeria = COALESCE($14, galeria),
        updated_at = NOW()
       WHERE id = 1
       RETURNING *`,
      [
        titulo ?? null,
        subtitulo ?? null,
        historia ?? null,
        missao ?? null,
        visao ?? null,
        valores ?? null,
        endereco ?? null,
        telefone ?? null,
        email ?? null,
        instagram ?? null,
        facebook ?? null,
        youtube ?? null,
        imagem_url ?? null,
        galeriaArray,
      ]
    )

    await audit({
      action: 'sobre.update',
      user_id: session.sub,
      user_login: session.nome,
      target: '1',
      ip,
    })

    return NextResponse.json({ pagina })
  } catch (err) {
    console.error('Erro ao atualizar pagina_sobre:', err)
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}
