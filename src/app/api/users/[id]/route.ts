import { NextRequest, NextResponse } from 'next/server'
import bcrypt from 'bcryptjs'
import { getSession } from '@/lib/auth'
import { query, queryOne } from '@/lib/db'
import { encrypt } from '@/lib/crypto'
import { audit, getClientIp, isSameOrigin } from '@/lib/security'
import type { User } from '@/types'

type Params = { params: { id: string } }

export async function GET(_request: NextRequest, { params }: Params) {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const user = await queryOne<User>(
      `SELECT id, nome_completo, telefone, login, role, primeiro_acesso, created_at
       FROM users WHERE id = $1`,
      [params.id]
    )

    if (!user) {
      return NextResponse.json({ error: 'Usuário não encontrado' }, { status: 404 })
    }

    return NextResponse.json({ user })
  } catch (err) {
    console.error('Erro ao buscar usuário:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}

export async function PUT(request: NextRequest, { params }: Params) {
  const ip = getClientIp(request)
  try {
    if (!isSameOrigin(request)) {
      return NextResponse.json({ error: 'Requisição inválida' }, { status: 403 })
    }
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const existing = await queryOne('SELECT id FROM users WHERE id = $1', [params.id])
    if (!existing) {
      return NextResponse.json({ error: 'Usuário não encontrado' }, { status: 404 })
    }

    const body = await request.json()
    const { nome_completo, telefone, login, role, ministerios, senha } = body as {
      nome_completo?: string
      telefone?: string
      login?: string
      role?: string
      ministerios?: string[]
      senha?: string
    }

    if (role) {
      const rolesValidas = ['admin_master', 'lider', 'membro']
      if (!rolesValidas.includes(role)) {
        return NextResponse.json({ error: 'Role inválida' }, { status: 400 })
      }
    }

    let senhaHash: string | null = null
    let senhaPlainEncrypted: string | null = null
    if (senha && senha.trim().length >= 4) {
      const plain = senha.trim()
      if (plain.length > 100) {
        return NextResponse.json({ error: 'Senha muito longa' }, { status: 400 })
      }
      senhaHash = await bcrypt.hash(plain, 12)
      senhaPlainEncrypted = encrypt(plain)
    }

    const [user] = await query<User>(
      `UPDATE users SET
        nome_completo  = COALESCE($1, nome_completo),
        telefone       = COALESCE($2, telefone),
        login          = COALESCE($3, login),
        role           = COALESCE($4::user_role, role),
        senha_hash     = COALESCE($5, senha_hash),
        senha_visivel  = COALESCE($6, senha_visivel),
        primeiro_acesso = CASE WHEN $5 IS NOT NULL THEN FALSE ELSE primeiro_acesso END,
        updated_at     = NOW()
       WHERE id = $7
       RETURNING id, nome_completo, telefone, login, role, primeiro_acesso, senha_visivel, created_at`,
      [
        nome_completo ?? null,
        telefone ?? null,
        login ?? null,
        role ?? null,
        senhaHash,
        senhaPlainEncrypted,
        params.id,
      ]
    )

    // Se role=lider e ministérios fornecidos, atualizar atribuições
    if (role === 'lider' && ministerios !== undefined) {
      await query('DELETE FROM lideres_ministerios WHERE user_id = $1', [params.id])
      for (const minId of ministerios) {
        await query(
          'INSERT INTO lideres_ministerios (user_id, ministerio_id) VALUES ($1, $2) ON CONFLICT DO NOTHING',
          [params.id, minId]
        )
      }
    }

    // Se mudou para não-lider, remover atribuições
    if (role && role !== 'lider') {
      await query('DELETE FROM lideres_ministerios WHERE user_id = $1', [params.id])
    }

    await audit({
      action: senhaHash ? 'user.update_with_password' : 'user.update',
      user_id: session.sub,
      user_login: session.nome,
      target: params.id,
      meta: {
        changes: Object.fromEntries(
          Object.entries({ nome_completo, telefone, login, role }).filter(
            ([, v]) => v !== undefined && v !== null
          )
        ),
      },
      ip,
    })

    return NextResponse.json({ user })
  } catch (err: unknown) {
    if (
      typeof err === 'object' &&
      err !== null &&
      'code' in err &&
      (err as { code: string }).code === '23505'
    ) {
      return NextResponse.json({ error: 'Login já está em uso' }, { status: 409 })
    }
    console.error('Erro ao atualizar usuário:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}

export async function DELETE(_request: NextRequest, { params }: Params) {
  const ip = getClientIp(_request)
  try {
    if (!isSameOrigin(_request)) {
      return NextResponse.json({ error: 'Requisição inválida' }, { status: 403 })
    }
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    // Não permitir excluir a si mesmo
    if (session.sub === params.id) {
      return NextResponse.json(
        { error: 'Você não pode excluir sua própria conta' },
        { status: 400 }
      )
    }

    const existing = await queryOne('SELECT id FROM users WHERE id = $1', [params.id])
    if (!existing) {
      return NextResponse.json({ error: 'Usuário não encontrado' }, { status: 404 })
    }

    await query('DELETE FROM users WHERE id = $1', [params.id])

    await audit({
      action: 'user.delete',
      user_id: session.sub,
      user_login: session.nome,
      target: params.id,
      ip,
    })

    return NextResponse.json({ message: 'Usuário excluído com sucesso' })
  } catch (err) {
    console.error('Erro ao excluir usuário:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}
