export type UserRole = 'admin_master' | 'lider' | 'membro'

export interface User {
  id: string
  nome_completo: string
  telefone: string
  login: string
  role: UserRole
  primeiro_acesso: boolean
  senha_visivel?: string | null
  foto_url?: string | null
  ministerios?: string[]
  created_at: string
}

export interface Ministerio {
  id: string
  nome: string
  descricao: string
  imagem_capa: string | null
  slug: string
  ativo: boolean
  created_at: string
}

export interface ExtraField {
  label: string
  valor: string
}

export interface Agenda {
  id: string
  ministerio_id: string
  titulo: string
  descricao: string | null
  data_evento: string
  local_evento: string | null
  imagem_url: string | null
  valor: number | string | null
  vestimenta: string | null
  o_que_levar: string | null
  link_inscricao: string | null
  extras: ExtraField[] | null
  created_at: string
  ministerio_nome?: string
}

export interface HorarioMinisterio {
  id: string
  ministerio_id: string
  titulo: string
  dia_semana: string
  horario: string
  local_evento: string | null
  observacao: string | null
  ativo: boolean
  created_at: string
}

export interface PGM {
  id: string
  nome_grupo: string
  lider_pgm: string
  endereco: string
  link_maps: string | null
  dia_semana: string
  horario: string
  ativo: boolean
}

export interface Banner {
  id: string
  titulo: string
  descricao: string | null
  imagem_url: string
  link_url: string | null
  ordem: number
  ativo: boolean
  data_evento: string | null
  local_evento: string | null
  valor: number | string | null
  vestimenta: string | null
  o_que_levar: string | null
  link_inscricao: string | null
  created_at: string
}

export interface PaginaSobre {
  id: number
  titulo: string
  subtitulo: string | null
  historia: string | null
  missao: string | null
  visao: string | null
  valores: string | null
  endereco: string | null
  telefone: string | null
  email: string | null
  instagram: string | null
  facebook: string | null
  youtube: string | null
  imagem_url: string | null
  galeria: string[]
  created_at: string
  updated_at: string
}

export interface LiderMinisterio {
  user_id: string
  ministerio_id: string
  ministerio_nome?: string
}

export interface TemaVisual {
  id: number
  bg: string
  header: string
  header_text: string
  primary_color: string
  primary_text: string
  card: string
  border_color: string
  accent: string
  text_color: string
  text_muted: string
  logo_url: string | null
  nome_igreja: string | null
  exibir_nome: boolean
  login_bg_url: string | null
  login_bg_color: string | null
  section_bg_color: string | null
  section_bg_url: string | null
  section_text_color: string | null
  updated_at: string
}

export interface JWTPayload {
  sub: string
  role: UserRole
  nome: string
  iat?: number
  exp?: number
}
