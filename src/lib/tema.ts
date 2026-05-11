import { queryOne } from './db'
import type { TemaVisual } from '@/types'

export const TEMA_DEFAULT: TemaVisual = {
  id: 1,
  bg: '#F8FAFC',
  header: '#FFFFFF',
  header_text: '#1E3A8A',
  primary_color: '#1D4ED8',
  primary_text: '#FFFFFF',
  card: '#FFFFFF',
  border_color: '#E2E8F0',
  accent: '#F59E0B',
  text_color: '#1E293B',
  text_muted: '#64748B',
  logo_url: null,
  nome_igreja: null,
  exibir_nome: true,
  login_bg_url: null,
  login_bg_color: '#1E3A8A',
  section_bg_color: null,
  section_bg_url: null,
  section_text_color: '#FFFFFF',
  updated_at: new Date().toISOString(),
}

export async function getTema(): Promise<TemaVisual> {
  try {
    const t = await queryOne<TemaVisual>('SELECT * FROM tema_visual WHERE id = 1')
    return t || TEMA_DEFAULT
  } catch {
    return TEMA_DEFAULT
  }
}

/** Gera o CSS com as variáveis :root pra ser injetado no <head> */
export function temaToCssVars(t: TemaVisual): string {
  return `:root {
  --app-bg: ${t.bg};
  --app-header: ${t.header};
  --app-header-text: ${t.header_text};
  --app-primary: ${t.primary_color};
  --app-primary-text: ${t.primary_text};
  --app-card: ${t.card};
  --app-border: ${t.border_color};
  --app-accent: ${t.accent};
  --app-text: ${t.text_color};
  --app-text-muted: ${t.text_muted};
  --app-section-text: ${t.section_text_color || '#FFFFFF'};
  --app-login-bg: ${t.login_bg_url ? `url("${t.login_bg_url}")` : 'none'};
  --app-login-bg-color: ${t.login_bg_color || '#1E3A8A'};
  --app-section-bg: ${t.section_bg_color || 'none'};
}`
}

/** Valida se uma string é uma cor hex válida (#RGB, #RRGGBB) */
export function isValidHex(s: string | undefined | null): boolean {
  if (!s) return false
  return /^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(s.trim())
}
