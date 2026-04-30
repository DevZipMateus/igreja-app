import { NextRequest, NextResponse } from 'next/server'
import bcrypt from 'bcryptjs'
import { getSession } from '@/lib/auth'
import { query } from '@/lib/db'
import type { User } from '@/types'

export async function GET() {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const users = await query<User>(
      `SELECT id, nome_completo, telefone, login, role, primeiro_acesso, created_at
       FROM users
       ORDER BY created_at DESC`
    )

    return NextResponse.json({ users })
  } catch (err) {
    console.error('Erro ao buscar usuários:', err)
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
    const { nome_completo, telefone, login, role = 'membro' } = body as {
      nome_completo?: string
      telefone?: string
      login?: string
      role?: string
    }

    if (!nome_completo || !login) {
      return NextResponse.json(
        { error: 'nome_completo e login são obrigatórios' },
        { status: 400 }
      )
    }

    const rolesValidas = ['admin_master', 'lider', 'membro']
    if (!rolesValidas.includes(role)) {
      return NextResponse.json({ error: 'Role inválida' }, { status: 400 })
    }

    // Senha padrão: Igreja2026
    const senhaHash = await bcrypt.hash('Igreja2026', 12)

    const [user] = await query<User>(
      `INSERT INTO users (nome_completo, telefone, login, senha_hash, role, primeiro_acesso)
       VALUES ($1, $2, $3, $4, $5, TRUE)
       RETURNING id, nome_completo, telefone, login, role, primeiro_acesso, created_at`,
      [nome_completo, telefone || null, login.trim().toLowerCase(), senhaHash, role]
    )

    return NextResponse.json({ user }, { status: 201 })
  } catch (err: unknown) {
    if (
      typeof err === 'object' &&
      err !== null &&
      'code' in err &&
      (err as { code: string }).code === '23505'
    ) {
      return NextResponse.json({ error: 'Login já está em uso' }, { status: 409 })
    }
    console.error('Erro ao criar usuário:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}
