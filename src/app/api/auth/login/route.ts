import { NextRequest, NextResponse } from 'next/server'
import bcrypt from 'bcryptjs'
import { queryOne } from '@/lib/db'
import { signToken } from '@/lib/auth'
import type { User } from '@/types'

export async function POST(request: NextRequest) {
  try {
    const body = await request.json()
    const { login, senha } = body as { login?: string; senha?: string }

    if (!login || !senha) {
      return NextResponse.json(
        { error: 'Login e senha são obrigatórios' },
        { status: 400 }
      )
    }

    const user = await queryOne<User & { senha_hash: string }>(
      'SELECT id, nome_completo, telefone, login, senha_hash, role, primeiro_acesso, created_at FROM users WHERE login = $1',
      [login.trim().toLowerCase()]
    )

    if (!user) {
      return NextResponse.json(
        { error: 'Login ou senha inválidos' },
        { status: 401 }
      )
    }

    const senhaCorreta = await bcrypt.compare(senha, user.senha_hash)
    if (!senhaCorreta) {
      return NextResponse.json(
        { error: 'Login ou senha inválidos' },
        { status: 401 }
      )
    }

    const token = await signToken({
      sub: user.id,
      role: user.role,
      nome: user.nome_completo,
    })

    const response = NextResponse.json({
      user: {
        id: user.id,
        nome_completo: user.nome_completo,
        telefone: user.telefone,
        login: user.login,
        role: user.role,
        primeiro_acesso: user.primeiro_acesso,
        created_at: user.created_at,
      },
      primeiro_acesso: user.primeiro_acesso,
    })

    response.cookies.set('auth_token', token, {
      httpOnly: true,
      secure: process.env.NODE_ENV === 'production',
      sameSite: 'lax',
      maxAge: 60 * 60 * 24 * 7, // 7 dias
      path: '/',
    })

    return response
  } catch (err) {
    console.error('Erro no login:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}
