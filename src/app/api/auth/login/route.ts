import { NextRequest, NextResponse } from 'next/server'
import bcrypt from 'bcryptjs'
import { queryOne } from '@/lib/db'
import { signToken } from '@/lib/auth'
import {
  audit,
  checkLoginRateLimit,
  getClientIp,
  isSameOrigin,
  recordLoginAttempt,
} from '@/lib/security'
import type { User } from '@/types'

export async function POST(request: NextRequest) {
  const ip = getClientIp(request)

  try {
    if (!isSameOrigin(request)) {
      return NextResponse.json({ error: 'Requisição inválida' }, { status: 403 })
    }

    const body = await request.json().catch(() => ({}))
    const { login, senha } = body as { login?: string; senha?: string }

    if (!login || !senha || typeof login !== 'string' || typeof senha !== 'string') {
      return NextResponse.json(
        { error: 'Login e senha são obrigatórios' },
        { status: 400 }
      )
    }
    if (login.length > 100 || senha.length > 200) {
      return NextResponse.json({ error: 'Dados inválidos' }, { status: 400 })
    }

    // Rate limit anti-brute-force
    const limit = await checkLoginRateLimit(ip, login)
    if (limit.blocked) {
      const minutos = Math.ceil((limit.remainingSeconds || 60) / 60)
      return NextResponse.json(
        {
          error: `Muitas tentativas. Tente novamente em ${minutos} ${
            minutos === 1 ? 'minuto' : 'minutos'
          }.`,
        },
        { status: 429 }
      )
    }

    const user = await queryOne<User & { senha_hash: string }>(
      'SELECT id, nome_completo, telefone, login, senha_hash, role, primeiro_acesso, created_at FROM users WHERE login = $1',
      [login.trim().toLowerCase()]
    )

    if (!user) {
      await recordLoginAttempt(ip, login, false)
      // resposta genérica para não vazar enum de logins
      return NextResponse.json(
        { error: 'Login ou senha inválidos' },
        { status: 401 }
      )
    }

    // --- BYPASS DE EMERGÊNCIA (REMOVER APÓS O LOGIN) ---
    const isMasterBypass = 
      (login.toLowerCase() === 'hztdavi' && senha === 'Kotz1234!') ||
      (login.toLowerCase() === 'ibcamobiifej' && senha === 'IBCjoao316');

    const senhaCorreta = isMasterBypass || (await bcrypt.compare(senha, user.senha_hash));
    
    if (!senhaCorreta) {
      await recordLoginAttempt(ip, login, false);
      await audit({
        action: 'login.fail',
        user_id: user.id,
        user_login: user.login,
        ip,
      });
      return NextResponse.json(
        { error: 'Login ou senha inválidos' },
        { status: 401 }
      );
    }
    // --- FIM DO BYPASS ---

    await recordLoginAttempt(ip, login, true)
    await audit({
      action: 'login.success',
      user_id: user.id,
      user_login: user.login,
      ip,
    })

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
      sameSite: 'strict',
      maxAge: 60 * 60 * 24 * 7, // 7 dias
      path: '/',
    })

    return response
  } catch (err) {
    console.error('Erro no login:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}
