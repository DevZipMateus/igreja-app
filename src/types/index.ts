export type UserRole = 'admin_master' | 'lider' | 'membro'

export interface User {
  id: string
  nome_completo: string
  telefone: string
  login: string
  role: UserRole
  primeiro_acesso: boolean
  senha_visivel?: string | null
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
  created_at: string
}

export interface LiderMinisterio {
  user_id: string
  ministerio_id: string
  ministerio_nome?: string
}

export interface JWTPayload {
  sub: string
  role: UserRole
  nome: string
  iat?: number
  exp?: number
}
