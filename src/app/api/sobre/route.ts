import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query, queryOne } from '@/lib/db'
import type { PaginaSobre } from '@/types'

export async function GET() {
  try {
    let pagina = await queryOne<PaginaSobre>('SELECT * FROM pagina_sobre WHERE id = 1')
    if (!pagina) {
      // MySQL: INSERT IGNORE para evitar erro se já existir
      await query('INSERT IGNORE INTO pagina_sobre (id, titulo) VALUES (1, "Sobre a Igreja")')
      pagina = await queryOne<PaginaSobre>('SELECT * FROM pagina_sobre WHERE id = 1')
    }
    return NextResponse.json({ pagina })
  } catch (err) {
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}

export async function PUT(request: NextRequest) {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })

    const body = await request.json()
    const { titulo, subtitulo, historia, missao, visao, valores, endereco, telefone, email, instagram, facebook, youtube, imagem_url, galeria } = body

    await query(
      `UPDATE pagina_sobre SET
        titulo = COALESCE(?, titulo), subtitulo = ?, historia = ?, missao = ?, visao = ?, valores = ?, 
        endereco = ?, telefone = ?, email = ?, instagram = ?, facebook = ?, youtube = ?, 
        imagem_url = ?, galeria = COALESCE(?, galeria)
       WHERE id = 1`,
      [titulo ?? null, subtitulo ?? null, historia ?? null, missao ?? null, visao ?? null, valores ?? null, endereco ?? null, telefone ?? null, email ?? null, instagram ?? null, facebook ?? null, youtube ?? null, imagem_url ?? null, galeria ? JSON.stringify(galeria) : null]
    )

    const pagina = await queryOne<PaginaSobre>('SELECT * FROM pagina_sobre WHERE id = 1')
    return NextResponse.json({ pagina })
  } catch (err) {
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}
