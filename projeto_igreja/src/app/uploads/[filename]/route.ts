import { NextRequest } from 'next/server'
import { readFile, stat } from 'fs/promises'
import path from 'path'

export const runtime = 'nodejs'
export const dynamic = 'force-dynamic'

const MIME: Record<string, string> = {
  jpg: 'image/jpeg',
  jpeg: 'image/jpeg',
  png: 'image/png',
  webp: 'image/webp',
  gif: 'image/gif',
  svg: 'image/svg+xml',
}

type Params = { params: { filename: string } }

export async function GET(_req: NextRequest, { params }: Params) {
  const filename = params.filename

  if (!filename || filename.includes('..') || filename.includes('/')) {
    return new Response('Invalid filename', { status: 400 })
  }

  const ext = (filename.split('.').pop() || '').toLowerCase()
  const contentType = MIME[ext] || 'application/octet-stream'

  const filePath = path.join(process.cwd(), 'public', 'uploads', filename)

  try {
    await stat(filePath)
    const data = await readFile(filePath)
    return new Response(new Uint8Array(data), {
      status: 200,
      headers: {
        'Content-Type': contentType,
        'Cache-Control': 'public, max-age=31536000, immutable',
      },
    })
  } catch {
    return new Response('Not found', { status: 404 })
  }
}
