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

    const decrypted = users.map((u) => ({
      ...u,
      senha_visivel: decrypt(u.senha_visivel),
    }))

    return NextResponse.json({ users: decrypted })
  } catch (err) {
    console.error('Erro ao buscar usuários:', err)
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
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
    const { nome_completo, telefone, login, role = 'membro', senha } = body

    if (!nome_completo || !login) {
      return NextResponse.json({ error: 'Nome e login são obrigatórios' }, { status: 400 })
    }

    const senhaPlaintext = senha && senha.trim().length >= 4 ? senha.trim() : 'Igreja2026'
    const senhaHash = await bcrypt.hash(senhaPlaintext, 12)
    const primeiroAcesso = !senha || senha.trim().length < 4

    // MySQL INSERT: Sem RETURNING. O db.ts fará a busca do objeto após o insertId.
    const rows = await query<User>(
      `INSERT INTO users (nome_completo, telefone, login, senha_hash, senha_visivel, role, primeiro_acesso)
       VALUES (?, ?, ?, ?, ?, ?, ?)`,
      [nome_completo, telefone || null, login.trim().toLowerCase(), senhaHash, encrypt(senhaPlaintext), role, primeiroAcesso]
    )

    const user = rows[0];

    await audit({
      action: 'user.create',
      user_id: session.sub,
      user_login: session.nome,
      target: String(user.id),
      meta: { login: user.login, role: user.role },
      ip,
    })

    return NextResponse.json({ user }, { status: 201 })
  } catch (err: any) {
    // Código de erro 1062 no MySQL = Duplicate Entry
    if (err.errno === 1062 || (err.message && err.message.includes('Duplicate'))) {
      return NextResponse.json({ error: 'Este login já está em uso' }, { status: 409 })
    }
    console.error('Erro ao criar usuário:', err)
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}
