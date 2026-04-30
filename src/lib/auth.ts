import { SignJWT, jwtVerify } from 'jose'
import { cookies } from 'next/headers'
import type { JWTPayload } from '@/types'

const getSecret = () =>
  new TextEncoder().encode(
    process.env.JWT_SECRET || 'fallback-mude-em-producao-32chars-min'
  )

export async function signToken(
  payload: Omit<JWTPayload, 'iat' | 'exp'>
): Promise<string> {
  return new SignJWT(payload as Record<string, unknown>)
    .setProtectedHeader({ alg: 'HS256' })
    .setIssuedAt()
    .setExpirationTime('7d')
    .sign(getSecret())
}

export async function verifyToken(token: string): Promise<JWTPayload | null> {
  try {
    const { payload } = await jwtVerify(token, getSecret())
    return payload as unknown as JWTPayload
  } catch {
    return null
  }
}

export async function getSession(): Promise<JWTPayload | null> {
  const cookieStore = await cookies()
  const token = cookieStore.get('auth_token')?.value
  if (!token) return null
  return verifyToken(token)
}

export function isAdmin(role: string): boolean {
  return role === 'admin_master'
}

export function isLider(role: string): boolean {
  return role === 'lider' || role === 'admin_master'
}

export function isMembro(role: string): boolean {
  return ['membro', 'lider', 'admin_master'].includes(role)
}
