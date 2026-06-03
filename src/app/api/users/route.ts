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

    // Busca todos os vínculos de liderança de uma vez para performance
    const allLiderancas = await query<{ user_id: number, ministerio_id: number }>(
      'SELECT user_id, ministerio_id FROM lideres_ministerios'
    )

    const decrypted = users.map((u) => {
      const userMins = allLiderancas
        .filter(l => String(l.user_id) === String(u.id))
        .map(l => String(l.ministerio_id))
      
      return {
        ...u,
        senha_visivel: decrypt(u.senha_visivel),
        ministerios: userMins
      }
    })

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
    if (err.errno === 1062 || (err.message && err.message.includes('Duplicate'))) {
      return NextResponse.json({ error: 'Este login já está em uso' }, { status: 409 })
    }
    console.error('Erro ao criar usuário:', err)
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}
