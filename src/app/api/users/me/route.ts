import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query, queryOne } from '@/lib/db'
import { audit, getClientIp, isSameOrigin } from '@/lib/security'
import type { User } from '@/types'

export const dynamic = 'force-dynamic'

export async function GET() {
  try {
    const session = await getSession()
    if (!session) {
      return NextResponse.json({ error: 'Não autenticado' }, { status: 401 })
    }
    const user = await queryOne<User>(
      `SELECT id, nome_completo, telefone, login, role, primeiro_acesso, foto_url, created_at
       FROM users WHERE id = $1`,
      [session.sub]
    )
    if (!user) {
      return NextResponse.json({ error: 'Usuário não encontrado' }, { status: 404 })
    }
    return NextResponse.json({ user })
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
    if (!session) {
      return NextResponse.json({ error: 'Não autenticado' }, { status: 401 })
    }

    const body = await request.json().catch(() => ({}))
    const { foto_url, telefone } = body as {
      foto_url?: string | null
      telefone?: string | null
    }

    // Validações leves
    if (foto_url !== undefined && foto_url !== null && typeof foto_url !== 'string') {
      return NextResponse.json({ error: 'foto_url inválida' }, { status: 400 })
    }
    if (telefone !== undefined && telefone !== null && String(telefone).length > 30) {
      return NextResponse.json({ error: 'telefone muito longo' }, { status: 400 })
    }

    const [user] = await query<User>(
      `UPDATE users SET
        foto_url = COALESCE($1::text, foto_url),
        telefone = COALESCE($2::text, telefone),
        updated_at = NOW()
       WHERE id = $3
       RETURNING id, nome_completo, telefone, login, role, primeiro_acesso, foto_url, created_at`,
      [
        foto_url === undefined ? null : foto_url,
        telefone === undefined ? null : telefone,
        session.sub,
      ]
    )

    await audit({
      action: 'user.update_self',
      user_id: session.sub,
      user_login: session.nome,
      target: session.sub,
      meta: foto_url !== undefined ? { foto_atualizada: true } : undefined,
      ip,
    })

    return NextResponse.json({ user })
  } catch {
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}
