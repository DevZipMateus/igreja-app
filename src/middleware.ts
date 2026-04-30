import { NextRequest, NextResponse } from 'next/server'
import { jwtVerify } from 'jose'

const getSecret = () =>
  new TextEncoder().encode(
    process.env.JWT_SECRET || 'fallback-mude-em-producao-32chars-min'
  )

export async function middleware(request: NextRequest) {
  const { pathname } = request.nextUrl
  const token = request.cookies.get('auth_token')?.value

  let payload: { sub?: string; role?: string; nome?: string } | null = null

  if (token) {
    try {
      const result = await jwtVerify(token, getSecret())
      payload = result.payload as { sub?: string; role?: string; nome?: string }
    } catch {
      payload = null
    }
  }

  // /pgms → requer qualquer usuário logado (membro+)
  if (pathname === '/pgms') {
    if (!payload) {
      const url = request.nextUrl.clone()
      url.pathname = '/login'
      url.searchParams.set('from', pathname)
      return NextResponse.redirect(url)
    }
  }

  // /painel/* → requer admin_master
  if (pathname.startsWith('/painel')) {
    if (!payload || payload.role !== 'admin_master') {
      const url = request.nextUrl.clone()
      url.pathname = '/login'
      url.searchParams.set('from', pathname)
      return NextResponse.redirect(url)
    }
  }

  // /lider/* → requer lider ou admin_master
  if (pathname.startsWith('/lider')) {
    if (!payload || !['lider', 'admin_master'].includes(payload.role ?? '')) {
      const url = request.nextUrl.clone()
      url.pathname = '/login'
      url.searchParams.set('from', pathname)
      return NextResponse.redirect(url)
    }
  }

  return NextResponse.next()
}

export const config = {
  matcher: ['/pgms', '/painel/:path*', '/lider/:path*'],
}
