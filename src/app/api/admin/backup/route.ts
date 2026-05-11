import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { getFullState, setFullState } from '@/lib/db'
import fs from 'fs'
import path from 'path'

const BACKUP_DIR = path.join(process.cwd(), 'backups')

export async function GET(request: NextRequest) {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const data = getFullState()
    const fileName = `backup_${new Date().toISOString().replace(/[:.]/g, '-')}.json`
    const filePath = path.join(BACKUP_DIR, fileName)

    if (!fs.existsSync(BACKUP_DIR)) {
      fs.mkdirSync(BACKUP_DIR, { recursive: true })
    }

    fs.writeFileSync(filePath, JSON.stringify(data, null, 2))

    return NextResponse.json({ 
      success: true, 
      message: 'Backup realizado com sucesso',
      file: fileName
    })
  } catch (error) {
    console.error('Erro no backup:', error)
    return NextResponse.json({ error: 'Erro ao realizar backup' }, { status: 500 })
  }
}

export async function POST(request: NextRequest) {
  try {
    const session = await getSession()
    if (!session || session.role !== 'admin_master') {
      return NextResponse.json({ error: 'Acesso negado' }, { status: 403 })
    }

    const { action, fileName } = await request.json()

    if (action === 'restore') {
      if (!fileName) return NextResponse.json({ error: 'Arquivo não especificado' }, { status: 400 })
      
      const filePath = path.join(BACKUP_DIR, fileName)
      if (!fs.existsSync(filePath)) {
        return NextResponse.json({ error: 'Arquivo de backup não encontrado' }, { status: 404 })
      }

      const content = fs.readFileSync(filePath, 'utf-8')
      const data = JSON.parse(content)
      
      setFullState(data)

      return NextResponse.json({ success: true, message: 'Dados restaurados com sucesso' })
    }

    if (action === 'list') {
      if (!fs.existsSync(BACKUP_DIR)) return NextResponse.json({ backups: [] })
      const files = fs.readdirSync(BACKUP_DIR)
        .filter(f => f.endsWith('.json'))
        .sort((a, b) => b.localeCompare(a))
      
      return NextResponse.json({ backups: files })
    }

    return NextResponse.json({ error: 'Ação inválida' }, { status: 400 })
  } catch (error) {
    console.error('Erro na restauração:', error)
    return NextResponse.json({ error: 'Erro ao processar backup' }, { status: 500 })
  }
}
