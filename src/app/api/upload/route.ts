import { NextRequest, NextResponse } from 'next/server'
import { getSession } from '@/lib/auth'
import { audit, getClientIp, isSameOrigin } from '@/lib/security'

export const runtime = 'nodejs'

const ALLOWED_MIME = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif']
const MAX_BYTES = 4 * 1024 * 1024 // Reduzido para 4MB para não sobrecarregar o banco com Base64 gigante

export async function POST(request: NextRequest) {
  const ip = getClientIp(request)
  try {
    if (!isSameOrigin(request)) {
      return NextResponse.json({ error: 'Requisição inválida' }, { status: 403 })
    }

    const session = await getSession()
    if (!session) {
      return NextResponse.json({ error: 'Não autenticado' }, { status: 401 })
    }

    const formData = await request.formData()
    const file = formData.get('file') as File | null
    if (!file) {
      return NextResponse.json({ error: 'Arquivo não enviado' }, { status: 400 })
    }

    if (!ALLOWED_MIME.includes(file.type)) {
      return NextResponse.json({ error: 'Formato inválido. Use JPG, PNG ou WEBP.' }, { status: 400 })
    }

    if (file.size > MAX_BYTES) {
      return NextResponse.json({ error: 'Imagem muito grande. Máximo 4MB para salvar no banco.' }, { status: 400 })
    }

    const arrayBuffer = await file.arrayBuffer()
    const buffer = Buffer.from(arrayBuffer)
    
    // Converte para Base64 Data URI
    const base64 = `data:${file.type};base64,${buffer.toString('base64')}`

    await audit({
      action: 'upload.database',
      user_id: session.sub,
      user_login: session.nome,
      target: 'database_blob',
      meta: { size: file.size, type: file.type },
      ip,
    })

    // Retorna a string Base64. O frontend vai mandar isso para o banco nas colunas LONGTEXT.
    return NextResponse.json({ url: base64 })
  } catch (err) {
    console.error('ERRO NO UPLOAD BASE64:', err)
    return NextResponse.json({ error: 'Erro ao processar imagem' }, { status: 500 })
  }
}
