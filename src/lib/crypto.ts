import { createCipheriv, createDecipheriv, randomBytes, createHash } from 'crypto'

/**
 * AES-256-GCM para criptografar dados sensíveis em repouso (ex: senha_visivel).
 * Formato armazenado: base64(iv | authTag | ciphertext)
 *
 * Requer ENCRYPTION_KEY no env (32 bytes em hex = 64 chars).
 */

const ALGO = 'aes-256-gcm'
const IV_LEN = 12 // GCM padrão
const TAG_LEN = 16

function getKey(): Buffer {
  const raw = process.env.ENCRYPTION_KEY
  if (!raw) {
    throw new Error('ENCRYPTION_KEY ausente no ambiente')
  }
  // Aceita hex 64 chars OU qualquer string (deriva via SHA-256 pra 32 bytes)
  if (/^[0-9a-fA-F]{64}$/.test(raw)) {
    return Buffer.from(raw, 'hex')
  }
  return createHash('sha256').update(raw).digest()
}

export function encrypt(plaintext: string | null | undefined): string | null {
  if (plaintext === null || plaintext === undefined || plaintext === '') return null
  const key = getKey()
  const iv = randomBytes(IV_LEN)
  const cipher = createCipheriv(ALGO, key, iv)
  const enc = Buffer.concat([cipher.update(plaintext, 'utf8'), cipher.final()])
  const tag = cipher.getAuthTag()
  // iv | tag | ciphertext  →  base64
  return Buffer.concat([iv, tag, enc]).toString('base64')
}

export function decrypt(stored: string | null | undefined): string | null {
  if (!stored) return null
  try {
    const buf = Buffer.from(stored, 'base64')
    if (buf.length < IV_LEN + TAG_LEN + 1) {
      // Não é payload encriptado válido (talvez seja texto plano legado)
      return stored
    }
    const iv = buf.subarray(0, IV_LEN)
    const tag = buf.subarray(IV_LEN, IV_LEN + TAG_LEN)
    const ciphertext = buf.subarray(IV_LEN + TAG_LEN)
    const key = getKey()
    const decipher = createDecipheriv(ALGO, key, iv)
    decipher.setAuthTag(tag)
    const dec = Buffer.concat([decipher.update(ciphertext), decipher.final()])
    return dec.toString('utf8')
  } catch {
    // Se falhar, devolve o valor cru (compatibilidade com dados legados em texto plano)
    return stored
  }
}
