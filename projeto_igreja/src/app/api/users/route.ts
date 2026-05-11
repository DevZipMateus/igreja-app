import { NextRequest, NextResponse } from 'next/server'
import bcrypt from 'bcryptjs'
import { getSession } from '@/lib/auth'
import { query } from '@/lib/db'
import { encrypt, decrypt } from '@/lib/crypto'
import { audit, getClientIp, isSameOrigin } from '@/lib/security'
import type { User } from '@/types'

export async function GET() {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const users = await query<User & { senha_visivel: string | null }>(
      `SELECT id, nome_completo, telefone, login, role, primeiro_acesso, senha_visivel, foto_url, created_at
       FROM users
       ORDER BY created_at DESC`
    )

    // Decripta senha_visivel ao retornar
    const decrypted = users.map((u) => ({
      ...u,
      senha_visivel: decrypt(u.senha_visivel),
    }))

    return NextResponse.json({ users: decrypted })
  } catch (err) {
    console.error('Erro ao buscar usuários:', err)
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
      nome_completo,
      telefone,
      login,
      role = 'membro',
      senha,
    } = body as {
      nome_completo?: string
      telefone?: string
      login?: string
      role?: string
      senha?: string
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

    const senhaPlaintext =
      senha && senha.trim().length >= 4 ? senha.trim() : 'Igreja2026'
    if (senhaPlaintext.length < 4 || senhaPlaintext.length > 100) {
      return NextResponse.json({ error: 'Senha inválida' }, { status: 400 })
    }
    const senhaHash = await bcrypt.hash(senhaPlaintext, 12)
    // Se admin definiu uma senha personalizada, não força primeiro acesso (já está pronta para uso)
    const primeiroAcesso = !senha || senha.trim().length < 4

    const [user] = await query<User>(
      `INSERT INTO users
        (nome_completo, telefone, login, senha_hash, senha_visivel, role, primeiro_acesso)
       VALUES ($1, $2, $3, $4, $5, $6, $7)
       RETURNING id, nome_completo, telefone, login, role, primeiro_acesso, senha_visivel, created_at`,
      [
        nome_completo,
        telefone || null,
        login.trim().toLowerCase(),
        senhaHash,
        encrypt(senhaPlaintext),
        role,
        primeiroAcesso,
      ]
    )

    await audit({
      action: 'user.create',
      user_id: session.sub,
      user_login: session.nome,
      target: user.id,
      meta: { login: user.login, role: user.role },
      ip,
    })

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
