import { NextRequest, NextResponse } from 'next/server'
import bcrypt from 'bcryptjs'
import { getSession } from '@/lib/auth'
import { query } from '@/lib/db'
import { encrypt } from '@/lib/crypto'

export async function POST(request: NextRequest) {
  try {
    const session = await getSession()
    if (!session) {
      return NextResponse.json({ error: 'Não autenticado' }, { status: 401 })
    }

    const body = await request.json()
    const { nova_senha, confirmar_senha } = body as {
      nova_senha?: string
      confirmar_senha?: string
    }

    if (!nova_senha || nova_senha.length < 8) {
      return NextResponse.json(
        { error: 'A senha deve ter no mínimo 8 caracteres' },
        { status: 400 }
      )
    }
    if (nova_senha.length > 100) {
      return NextResponse.json({ error: 'Senha muito longa' }, { status: 400 })
    }

    if (nova_senha !== confirmar_senha) {
      return NextResponse.json(
        { error: 'As senhas não coincidem' },
        { status: 400 }
      )
    }

    const hash = await bcrypt.hash(nova_senha, 12)

    await query(
      'UPDATE users SET senha_hash = $1, senha_visivel = $2, primeiro_acesso = FALSE, updated_at = NOW() WHERE id = $3',
      [hash, encrypt(nova_senha), session.sub]
    )

    return NextResponse.json({ message: 'Senha alterada com sucesso' })
  } catch (err) {
    console.error('Erro ao trocar senha:', err)
    return NextResponse.json({ error: 'Erro interno do servidor' }, { status: 500 })
  }
}
