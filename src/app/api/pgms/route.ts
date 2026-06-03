import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { query } from '@/lib/db'
import type { PGM } from '@/types'

export async function GET() {
  try {
    const session = await getSession()
    // Regra: Só quem está logado (Membro ou superior) vê PGMs
    if (!session) {
      return NextResponse.json({ error: 'Acesso restrito a membros' }, { status: 401 })
    }

    const pgms = await query<PGM>(
      `SELECT id, nome_grupo, lider_pgm, endereco, link_maps, dia_semana,
              TIME_FORMAT(horario, '%H:%i') AS horario, ativo
       FROM pgms
       WHERE ativo = TRUE
       ORDER BY 
        CASE dia_semana 
          WHEN 'Segunda' THEN 1 WHEN 'Terça' THEN 2 WHEN 'Quarta' THEN 3 
          WHEN 'Quinta' THEN 4 WHEN 'Sexta' THEN 5 WHEN 'Sábado' THEN 6 
          WHEN 'Domingo' THEN 7 ELSE 8 END, 
        horario ASC`
    )

    return NextResponse.json({ pgms })
  } catch (err) {
    console.error('Erro ao buscar PGMs:', err)
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}

export async function POST(request: NextRequest) {
  try {
    const session = await getSession()
    // Apenas Master pode criar PGMs (conforme sua lógica)
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const body = await request.json()
    const { nome_grupo, lider_pgm, endereco, link_maps, dia_semana, horario, ativo = true } = body

    if (!nome_grupo || !lider_pgm || !endereco || !dia_semana || !horario) {
      return NextResponse.json({ error: 'Campos obrigatórios faltando' }, { status: 400 })
    }

    const rows = await query<PGM>(
      `INSERT INTO pgms (nome_grupo, lider_pgm, endereco, link_maps, dia_semana, horario, ativo)
       VALUES (?, ?, ?, ?, ?, ?, ?)`,
      [nome_grupo, lider_pgm, endereco, link_maps || null, dia_semana, horario, ativo]
    )

    // Recupera formatado após o insert
    const pgmId = rows[0].id;
    const [pgm] = await query<PGM>(
      `SELECT id, nome_grupo, lider_pgm, endereco, link_maps, dia_semana,
              TIME_FORMAT(horario, '%H:%i') AS horario, ativo
       FROM pgms WHERE id = ?`, [pgmId]
    );

    return NextResponse.json({ pgm }, { status: 201 })
  } catch (err) {
    console.error('Erro ao criar PGM:', err)
    return NextResponse.json({ error: 'Erro interno' }, { status: 500 })
  }
}
