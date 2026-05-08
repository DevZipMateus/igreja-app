-- ============================================================
-- Schema do Sistema de Gestão Eclesiástica
-- ============================================================

CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

-- ============================================================
-- ENUM: Roles de usuário
-- ============================================================
DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'user_role') THEN
    CREATE TYPE user_role AS ENUM ('admin_master', 'lider', 'membro');
  END IF;
END$$;

-- ============================================================
-- Função para atualizar updated_at automaticamente
-- ============================================================
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
  NEW.updated_at = NOW();
  RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- ============================================================
-- Tabela: users
-- Armazena todos os usuários do sistema (membros, líderes, admins)
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
  id             UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
  nome_completo  VARCHAR(200) NOT NULL,
  telefone       VARCHAR(20),
  login          VARCHAR(100) NOT NULL UNIQUE,
  senha_hash     TEXT NOT NULL,
  senha_visivel  VARCHAR(200),
  foto_url       TEXT,
  role           user_role NOT NULL DEFAULT 'membro',
  primeiro_acesso BOOLEAN NOT NULL DEFAULT TRUE,
  created_at     TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at     TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

ALTER TABLE users ADD COLUMN IF NOT EXISTS senha_visivel VARCHAR(200);
ALTER TABLE users ADD COLUMN IF NOT EXISTS foto_url      TEXT;

COMMENT ON TABLE users IS 'Usuários do sistema: membros, líderes e administradores';
COMMENT ON COLUMN users.login IS 'Login único do usuário (não é email obrigatoriamente)';
COMMENT ON COLUMN users.primeiro_acesso IS 'TRUE enquanto o usuário não trocou a senha padrão';
COMMENT ON COLUMN users.role IS 'Papel do usuário: admin_master, lider ou membro';

CREATE INDEX IF NOT EXISTS idx_users_login ON users(login);
CREATE INDEX IF NOT EXISTS idx_users_role ON users(role);

DO $$ BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_trigger WHERE tgname = 'trg_users_updated_at') THEN
    CREATE TRIGGER trg_users_updated_at
      BEFORE UPDATE ON users
      FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
  END IF;
END $$;

-- ============================================================
-- Tabela: ministerios
-- Ministérios da igreja (jovens, mulheres, homens, etc.)
-- ============================================================
CREATE TABLE IF NOT EXISTS ministerios (
  id          UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
  nome        VARCHAR(150) NOT NULL,
  descricao   TEXT,
  imagem_capa TEXT,
  slug        VARCHAR(100) NOT NULL UNIQUE,
  ativo       BOOLEAN NOT NULL DEFAULT TRUE,
  created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

COMMENT ON TABLE ministerios IS 'Ministérios da igreja com suas informações públicas';
COMMENT ON COLUMN ministerios.slug IS 'Identificador amigável para URL (ex: jovens, mulheres)';
COMMENT ON COLUMN ministerios.imagem_capa IS 'URL da imagem de capa do ministério';

CREATE INDEX IF NOT EXISTS idx_ministerios_slug ON ministerios(slug);
CREATE INDEX IF NOT EXISTS idx_ministerios_ativo ON ministerios(ativo);

DO $$ BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_trigger WHERE tgname = 'trg_ministerios_updated_at') THEN
    CREATE TRIGGER trg_ministerios_updated_at
      BEFORE UPDATE ON ministerios
      FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
  END IF;
END $$;

-- ============================================================
-- Tabela: agendas
-- Eventos e atividades dos ministérios
-- ============================================================
CREATE TABLE IF NOT EXISTS agendas (
  id            UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
  ministerio_id UUID NOT NULL REFERENCES ministerios(id) ON DELETE CASCADE,
  titulo        VARCHAR(200) NOT NULL,
  descricao     TEXT,
  data_evento   TIMESTAMPTZ NOT NULL,
  local_evento  VARCHAR(300),
  imagem_url    TEXT,
  created_at    TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at    TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

COMMENT ON TABLE agendas IS 'Agenda de eventos dos ministérios';
COMMENT ON COLUMN agendas.ministerio_id IS 'Ministério ao qual o evento pertence';
COMMENT ON COLUMN agendas.data_evento IS 'Data e hora do evento com timezone';

CREATE INDEX IF NOT EXISTS idx_agendas_ministerio_id ON agendas(ministerio_id);
CREATE INDEX IF NOT EXISTS idx_agendas_data_evento ON agendas(data_evento);

DO $$ BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_trigger WHERE tgname = 'trg_agendas_updated_at') THEN
    CREATE TRIGGER trg_agendas_updated_at
      BEFORE UPDATE ON agendas
      FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
  END IF;
END $$;

-- Colunas extras para a tabela agendas (eventos com mais detalhes)
ALTER TABLE agendas
  ADD COLUMN IF NOT EXISTS valor          NUMERIC(10,2),
  ADD COLUMN IF NOT EXISTS vestimenta     TEXT,
  ADD COLUMN IF NOT EXISTS o_que_levar    TEXT,
  ADD COLUMN IF NOT EXISTS link_inscricao TEXT,
  ADD COLUMN IF NOT EXISTS extras         JSONB;

COMMENT ON COLUMN agendas.valor IS 'Valor da inscrição/contribuição (NULL = gratuito)';
COMMENT ON COLUMN agendas.vestimenta IS 'Roupa apropriada / dress code do evento';
COMMENT ON COLUMN agendas.o_que_levar IS 'Itens que os participantes devem levar';
COMMENT ON COLUMN agendas.extras IS 'Campos personalizados: [{"label":"...","valor":"..."}]';

-- ============================================================
-- Tabela: horarios_ministerios
-- Horários fixos / reuniões recorrentes de cada ministério
-- ============================================================
CREATE TABLE IF NOT EXISTS horarios_ministerios (
  id            UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
  ministerio_id UUID NOT NULL REFERENCES ministerios(id) ON DELETE CASCADE,
  titulo        VARCHAR(150) NOT NULL,
  dia_semana    VARCHAR(20) NOT NULL,
  horario       TIME NOT NULL,
  local_evento  VARCHAR(300),
  observacao    TEXT,
  ativo         BOOLEAN NOT NULL DEFAULT TRUE,
  created_at    TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at    TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

COMMENT ON TABLE horarios_ministerios IS 'Horários fixos (reuniões recorrentes) de cada ministério';
COMMENT ON COLUMN horarios_ministerios.dia_semana IS 'Segunda, Terça, Quarta, Quinta, Sexta, Sábado, Domingo';

CREATE INDEX IF NOT EXISTS idx_horarios_min_id ON horarios_ministerios(ministerio_id);
CREATE INDEX IF NOT EXISTS idx_horarios_ativo ON horarios_ministerios(ativo);

DO $$ BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM pg_trigger WHERE tgname = 'trg_horarios_min_updated_at'
  ) THEN
    CREATE TRIGGER trg_horarios_min_updated_at
      BEFORE UPDATE ON horarios_ministerios
      FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
  END IF;
END $$;

-- ============================================================
-- Tabela: pgms
-- Grupos de comunidade (PGMs - Pequenos Grupos ou similar)
-- ============================================================
CREATE TABLE IF NOT EXISTS pgms (
  id          UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
  nome_grupo  VARCHAR(150) NOT NULL,
  lider_pgm   VARCHAR(150) NOT NULL,
  endereco    VARCHAR(300) NOT NULL,
  link_maps   TEXT,
  dia_semana  VARCHAR(20) NOT NULL,
  horario     TIME NOT NULL,
  ativo       BOOLEAN NOT NULL DEFAULT TRUE,
  created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

COMMENT ON TABLE pgms IS 'Pequenos Grupos de Membros - reuniões semanais em casas';
COMMENT ON COLUMN pgms.lider_pgm IS 'Nome do líder responsável pelo PGM';
COMMENT ON COLUMN pgms.link_maps IS 'Link para Google Maps ou similar';
COMMENT ON COLUMN pgms.dia_semana IS 'Dia da semana (Segunda, Terça, etc.)';

CREATE INDEX IF NOT EXISTS idx_pgms_ativo ON pgms(ativo);

-- ============================================================
-- Tabela: lideres_ministerios
-- Relacionamento N:N entre líderes e ministérios que gerenciam
-- ============================================================
CREATE TABLE IF NOT EXISTS lideres_ministerios (
  id            UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
  user_id       UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  ministerio_id UUID NOT NULL REFERENCES ministerios(id) ON DELETE CASCADE,
  created_at    TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  UNIQUE(user_id, ministerio_id)
);

COMMENT ON TABLE lideres_ministerios IS 'Associação de líderes aos ministérios que gerenciam';
COMMENT ON COLUMN lideres_ministerios.user_id IS 'Referência ao usuário com role=lider';
COMMENT ON COLUMN lideres_ministerios.ministerio_id IS 'Ministério que este líder gerencia';

CREATE INDEX IF NOT EXISTS idx_lideres_ministerios_user_id ON lideres_ministerios(user_id);
CREATE INDEX IF NOT EXISTS idx_lideres_ministerios_ministerio_id ON lideres_ministerios(ministerio_id);

-- ============================================================
-- Tabela: banners
-- Banners de eventos exibidos no carrossel da página inicial
-- Gerenciados exclusivamente pelo admin master
-- ============================================================
CREATE TABLE IF NOT EXISTS banners (
  id          UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
  titulo      VARCHAR(200) NOT NULL,
  descricao   TEXT,
  imagem_url  TEXT NOT NULL,
  link_url    TEXT,
  ordem       INTEGER NOT NULL DEFAULT 0,
  ativo       BOOLEAN NOT NULL DEFAULT TRUE,
  created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

COMMENT ON TABLE banners IS 'Banners de eventos exibidos no carrossel da página inicial';
COMMENT ON COLUMN banners.imagem_url IS 'URL da imagem do banner (formato wide recomendado: 1600x600)';
COMMENT ON COLUMN banners.link_url IS 'URL opcional para onde o banner direciona ao ser clicado';
COMMENT ON COLUMN banners.ordem IS 'Ordem de exibição no carrossel (menor primeiro)';

CREATE INDEX IF NOT EXISTS idx_banners_ativo ON banners(ativo);
CREATE INDEX IF NOT EXISTS idx_banners_ordem ON banners(ordem);

-- Colunas extras: cada banner pode ser também um evento
ALTER TABLE banners
  ADD COLUMN IF NOT EXISTS data_evento     TIMESTAMPTZ,
  ADD COLUMN IF NOT EXISTS local_evento    VARCHAR(300),
  ADD COLUMN IF NOT EXISTS valor           NUMERIC(10,2),
  ADD COLUMN IF NOT EXISTS vestimenta      TEXT,
  ADD COLUMN IF NOT EXISTS o_que_levar     TEXT,
  ADD COLUMN IF NOT EXISTS link_inscricao  TEXT;

COMMENT ON COLUMN banners.data_evento IS 'Data/hora do evento (NULL = somente banner promocional)';
COMMENT ON COLUMN banners.link_inscricao IS 'URL externa para inscrição (Google Forms, etc.)';

-- ============================================================
-- Tabela: pagina_sobre
-- Conteúdo da página "Sobre a Igreja" (singleton, gerenciado pelo admin master)
-- ============================================================
CREATE TABLE IF NOT EXISTS pagina_sobre (
  id          SMALLINT PRIMARY KEY DEFAULT 1,
  titulo      VARCHAR(200) NOT NULL DEFAULT 'Sobre a Igreja',
  subtitulo   VARCHAR(300),
  historia    TEXT,
  missao      TEXT,
  visao       TEXT,
  valores     TEXT,
  endereco    VARCHAR(300),
  telefone    VARCHAR(50),
  email       VARCHAR(150),
  instagram   VARCHAR(150),
  facebook    VARCHAR(150),
  youtube     VARCHAR(150),
  imagem_url  TEXT,
  galeria     TEXT[] NOT NULL DEFAULT '{}'::TEXT[],
  created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  CONSTRAINT pagina_sobre_singleton CHECK (id = 1)
);

ALTER TABLE pagina_sobre ADD COLUMN IF NOT EXISTS galeria TEXT[] NOT NULL DEFAULT '{}'::TEXT[];

-- Garante que existe sempre 1 registro
INSERT INTO pagina_sobre (id, titulo) VALUES (1, 'Sobre a Igreja') ON CONFLICT (id) DO NOTHING;

DO $$ BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_trigger WHERE tgname = 'trg_pagina_sobre_updated_at') THEN
    CREATE TRIGGER trg_pagina_sobre_updated_at
      BEFORE UPDATE ON pagina_sobre
      FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
  END IF;
END $$;

-- ============================================================
-- Tabela: login_attempts
-- Registra tentativas de login para rate limiting
-- ============================================================
CREATE TABLE IF NOT EXISTS login_attempts (
  id         BIGSERIAL PRIMARY KEY,
  ip         VARCHAR(64) NOT NULL,
  login      VARCHAR(100),
  sucesso    BOOLEAN NOT NULL DEFAULT FALSE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_login_attempts_ip_ts ON login_attempts(ip, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_login_attempts_login_ts ON login_attempts(login, created_at DESC);

-- ============================================================
-- Tabela: audit_log
-- Registra ações sensíveis (login, criação/edição/exclusão de usuário, etc.)
-- ============================================================
CREATE TABLE IF NOT EXISTS audit_log (
  id         BIGSERIAL PRIMARY KEY,
  user_id    UUID,
  user_login VARCHAR(100),
  action     VARCHAR(50) NOT NULL,
  target     VARCHAR(200),
  meta       JSONB,
  ip         VARCHAR(64),
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_audit_user_ts ON audit_log(user_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_audit_action_ts ON audit_log(action, created_at DESC);

-- ============================================================
-- Tabela: tema_visual
-- Cores customizáveis pelo admin master (singleton)
-- ============================================================
CREATE TABLE IF NOT EXISTS tema_visual (
  id            SMALLINT PRIMARY KEY DEFAULT 1,
  bg            VARCHAR(20) NOT NULL DEFAULT '#F8FAFC',
  header        VARCHAR(20) NOT NULL DEFAULT '#FFFFFF',
  header_text   VARCHAR(20) NOT NULL DEFAULT '#1E3A8A',
  primary_color VARCHAR(20) NOT NULL DEFAULT '#1D4ED8',
  primary_text  VARCHAR(20) NOT NULL DEFAULT '#FFFFFF',
  card          VARCHAR(20) NOT NULL DEFAULT '#FFFFFF',
  border_color  VARCHAR(20) NOT NULL DEFAULT '#E2E8F0',
  accent        VARCHAR(20) NOT NULL DEFAULT '#F59E0B',
  text_color    VARCHAR(20) NOT NULL DEFAULT '#1E293B',
  text_muted    VARCHAR(20) NOT NULL DEFAULT '#64748B',
  logo_url      TEXT,
  nome_igreja   VARCHAR(100),
  exibir_nome   BOOLEAN NOT NULL DEFAULT TRUE,
  updated_at    TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  CONSTRAINT tema_visual_singleton CHECK (id = 1)
);
ALTER TABLE tema_visual
  ADD COLUMN IF NOT EXISTS logo_url    TEXT,
  ADD COLUMN IF NOT EXISTS nome_igreja VARCHAR(100),
  ADD COLUMN IF NOT EXISTS exibir_nome BOOLEAN NOT NULL DEFAULT TRUE;

INSERT INTO tema_visual (id) VALUES (1) ON CONFLICT (id) DO NOTHING;

DO $$ BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_trigger WHERE tgname = 'trg_banners_updated_at') THEN
    CREATE TRIGGER trg_banners_updated_at
      BEFORE UPDATE ON banners
      FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
  END IF;
END $$;
