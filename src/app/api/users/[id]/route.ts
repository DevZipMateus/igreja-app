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

    const user = await queryOne<User & { ministerios?: string[] }>(
      `SELECT id, nome_completo, telefone, login, role, primeiro_acesso, created_at
       FROM users WHERE id = ?`,
      [params.id]
    )

    if (!user) return NextResponse.json({ error: 'Usuário não encontrado' }, { status: 404 })

    // Busca os ministérios que ele lidera
    const mins = await query<{ ministerio_id: number }>(
      'SELECT ministerio_id FROM lideres_ministerios WHERE user_id = ?',
      [params.id]
    )
    user.ministerios = mins.map(m => String(m.ministerio_id))

    return NextResponse.json({ user })
  } catch (err) {
    console.error('Erro ao buscar usuário:', err)
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}

export async function PUT(request: NextRequest, { params }: Params) {
  const ip = getClientIp(request)
  try {
    if (!isSameOrigin(request)) return NextResponse.json({ error: 'Requisição inválida' }, { status: 403 })
    
    const session = await getSession()
    if (!session || session.role !== 'admin_master') return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })

    const body = await request.json()
    const { nome_completo, telefone, login, role, ministerios, senha } = body

    let senhaHash: string | null = null
    let senhaPlainEncrypted: string | null = null
    if (senha && senha.trim().length >= 4) {
      senhaHash = await bcrypt.hash(senha.trim(), 12)
      senhaPlainEncrypted = encrypt(senha.trim())
    }

    await query(
      `UPDATE users SET
        nome_completo   = COALESCE(?, nome_completo),
        telefone        = COALESCE(?, telefone),
        login           = COALESCE(?, login),
        role            = COALESCE(?, role),
        senha_hash      = COALESCE(?, senha_hash),
        senha_visivel   = COALESCE(?, senha_visivel),
        primeiro_acesso = CASE WHEN ? IS NOT NULL THEN FALSE ELSE primeiro_acesso END
       WHERE id = ?`,
      [
        nome_completo ?? null, 
        telefone ?? null, 
        login ?? null, 
        role ?? null, 
        senhaHash ?? null, 
        senhaPlainEncrypted ?? null, 
        senhaHash ?? null, 
        params.id
      ]
    )

    // Sincroniza Ministérios do Líder
    if (role === 'lider' && Array.isArray(ministerios)) {
      await query('DELETE FROM lideres_ministerios WHERE user_id = ?', [params.id]);
      for (const minId of ministerios) {
        if (minId) {
          await query('INSERT IGNORE INTO lideres_ministerios (user_id, ministerio_id) VALUES (?, ?)', [params.id, minId]);
        }
      }
    } else if (role && role !== 'lider') {
      await query('DELETE FROM lideres_ministerios WHERE user_id = ?', [params.id])
    }

    const user = await queryOne<User>('SELECT * FROM users WHERE id = ?', [params.id])

    await audit({
      action: senhaHash ? 'user.update_password' : 'user.update',
      user_id: session.sub,
      user_login: session.nome,
      target: params.id,
      ip,
    })

    return NextResponse.json({ user })
  } catch (err: any) {
    if (err.errno === 1062) return NextResponse.json({ error: 'Login em uso' }, { status: 409 })
    console.error('Erro ao atualizar usuário:', err)
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}

export async function DELETE(_request: NextRequest, { params }: Params) {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    if (session.sub === params.id) return NextResponse.json({ error: 'Não pode excluir a si mesmo' }, { status: 400 })

    await query('DELETE FROM users WHERE id = ?', [params.id])
    return NextResponse.json({ message: 'Usuário excluído' })
  } catch (err) {
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}
