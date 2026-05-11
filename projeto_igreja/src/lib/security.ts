import { NextRequest } from 'next/server'
import { query } from './db'

export function getClientIp(req: NextRequest): string {
  const fwd = req.headers.get('x-forwarded-for')
  if (fwd) return fwd.split(',')[0].trim()
  const real = req.headers.get('x-real-ip')
  if (real) return real.trim()
  return 'unknown'
}

const MAX_FAILS_PER_WINDOW = 5
const WINDOW_MINUTES = 15

export async function checkLoginRateLimit(
  ip: string,
  login?: string
): Promise<{ blocked: boolean; remainingSeconds?: number }> {
  try {
    const rows = await query<{ count: string; oldest: string }>(
      `SELECT COUNT(*)::text AS count,
              EXTRACT(EPOCH FROM MIN(created_at))::text AS oldest
       FROM login_attempts
       WHERE sucesso = FALSE
         AND created_at > NOW() - ($1 || ' minutes')::interval
         AND (ip = $2 ${login ? 'OR login = $3' : ''})`,
      login ? [String(WINDOW_MINUTES), ip, login.toLowerCase()] : [String(WINDOW_MINUTES), ip]
    )
    const count = parseInt(rows[0]?.count ?? '0', 10)
    if (count >= MAX_FAILS_PER_WINDOW) {
      const oldestEpoch = parseFloat(rows[0]?.oldest ?? '0')
      const expiresAt = oldestEpoch + WINDOW_MINUTES * 60
      const remaining = Math.max(1, Math.ceil(expiresAt - Date.now() / 1000))
      return { blocked: true, remainingSeconds: remaining }
    }
    return { blocked: false }
  } catch {
    // Falha de banco não pode travar o login — log e libera
    return { blocked: false }
  }
}

export async function recordLoginAttempt(
  ip: string,
  login: string | undefined,
  sucesso: boolean
) {
  try {
    await query(
      'INSERT INTO login_attempts (ip, login, sucesso) VALUES ($1, $2, $3)',
      [ip, login?.toLowerCase() || null, sucesso]
    )
    // Limpa registros antigos (> 24h) ocasionalmente
    if (Math.random() < 0.05) {
      await query(`DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL '24 hours'`)
    }
  } catch {
    // ignora
  }
}

export interface AuditEntry {
  user_id?: string | null
  user_login?: string | null
  action: string
  target?: string | null
  meta?: Record<string, unknown> | null
  ip?: string | null
}

export async function audit(entry: AuditEntry) {
  try {
    await query(
      `INSERT INTO audit_log (user_id, user_login, action, target, meta, ip)
       VALUES ($1, $2, $3, $4, $5, $6)`,
      [
        entry.user_id || null,
        entry.user_login || null,
        entry.action,
        entry.target || null,
        entry.meta ? JSON.stringify(entry.meta) : null,
        entry.ip || null,
      ]
    )
  } catch {
    // não deve quebrar o request
  }
}

/**
 * CSRF: valida que o request veio da mesma origem (Origin/Referer).
 * Retorna true se válido (mesma origem ou ausente em GET/HEAD).
 */
export function isSameOrigin(req: NextRequest): boolean {
  const method = req.method.toUpperCase()
  if (method === 'GET' || method === 'HEAD' || method === 'OPTIONS') return true

  const origin = req.headers.get('origin')
  const referer = req.headers.get('referer')
  const host = req.headers.get('host')
  if (!host) return false

  const expectedHosts = [host, `localhost:${host.split(':')[1] || ''}`]

  if (origin) {
    try {
      const u = new URL(origin)
      return expectedHosts.includes(u.host)
    } catch {
      return false
    }
  }
  if (referer) {
    try {
      const u = new URL(referer)
      return expectedHosts.includes(u.host)
    } catch {
      return false
    }
  }
  // Sem Origin/Referer em mutação → bloqueia (suspeito)
  return false
}
