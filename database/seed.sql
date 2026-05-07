-- ============================================================
-- Dados iniciais do Sistema de Gestão Eclesiástica
-- ============================================================
-- Senha padrão: Igreja2026
-- Hash bcrypt (rounds=12) de 'Igreja2026':
-- $2b$12$aA10Zd1zdl/Ep1vnhHcdfOV3k8raSemh/4LRu29n5hABAffAyH2Gy
-- ============================================================

-- Admin Master
INSERT INTO users (nome_completo, telefone, login, senha_hash, role, primeiro_acesso)
VALUES (
  'Administrador Master',
  '(11) 99999-0000',
  'admin',
  '$2b$12$aA10Zd1zdl/Ep1vnhHcdfOV3k8raSemh/4LRu29n5hABAffAyH2Gy',
  'admin_master',
  FALSE
)
ON CONFLICT (login) DO NOTHING;

-- Líder de exemplo
INSERT INTO users (nome_completo, telefone, login, senha_hash, role, primeiro_acesso)
VALUES (
  'João Silva',
  '(11) 98888-1111',
  'joao.lider',
  '$2b$12$aA10Zd1zdl/Ep1vnhHcdfOV3k8raSemh/4LRu29n5hABAffAyH2Gy',
  'lider',
  TRUE
)
ON CONFLICT (login) DO NOTHING;

-- Membro de exemplo
INSERT INTO users (nome_completo, telefone, login, senha_hash, role, primeiro_acesso)
VALUES (
  'Maria Oliveira',
  '(11) 97777-2222',
  'maria.membro',
  '$2b$12$aA10Zd1zdl/Ep1vnhHcdfOV3k8raSemh/4LRu29n5hABAffAyH2Gy',
  'membro',
  TRUE
)
ON CONFLICT (login) DO NOTHING;

-- ============================================================
-- Ministérios
-- ============================================================
INSERT INTO ministerios (nome, descricao, slug, imagem_capa, ativo)
VALUES (
  'Ministério de Jovens',
  'Um espaço de fé, comunhão e crescimento para a juventude. Realizamos cultos, retiros e ações sociais para alcançar nossa geração.',
  'jovens',
  'https://images.unsplash.com/photo-1529156069898-49953e39b3ac?w=800&q=80',
  TRUE
),
(
  'Ministério de Mulheres',
  'Fortalecendo mulheres na fé e no propósito. Estudos bíblicos, encontros e eventos especiais para edificar e conectar.',
  'mulheres',
  'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=800&q=80',
  TRUE
),
(
  'Ministério de Homens',
  'Homens de caráter, fé e propósito. Encontros mensais, retiros e grupos de responsabilidade mútua.',
  'homens',
  'https://images.unsplash.com/photo-1552664730-d307ca884978?w=800&q=80',
  TRUE
)
ON CONFLICT (slug) DO NOTHING;

-- ============================================================
-- Agendas (eventos do Ministério Jovens)
-- ============================================================
INSERT INTO agendas (ministerio_id, titulo, descricao, data_evento, local_evento)
SELECT
  m.id,
  'Culto de Jovens - Abril',
  'Venha participar do nosso culto mensal! Adoração, palavra poderosa e muita comunhão. Não perca!',
  NOW() + INTERVAL '7 days',
  'Salão Principal da Igreja - Rua das Flores, 123'
FROM ministerios m WHERE m.slug = 'jovens'
ON CONFLICT DO NOTHING;

INSERT INTO agendas (ministerio_id, titulo, descricao, data_evento, local_evento)
SELECT
  m.id,
  'Retiro de Jovens 2026',
  'Final de semana de imersão espiritual, worship, palestras e muita diversão. Vagas limitadas!',
  NOW() + INTERVAL '30 days',
  'Sítio Boa Esperança - Estrada Rural km 15'
FROM ministerios m WHERE m.slug = 'jovens'
ON CONFLICT DO NOTHING;

INSERT INTO agendas (ministerio_id, titulo, descricao, data_evento, local_evento)
SELECT
  m.id,
  'Encontro de Mulheres - Cuidando do Interior',
  'Um dia especial para cuidar da alma. Palestra, dinâmicas e momentos de oração.',
  NOW() + INTERVAL '14 days',
  'Salão de Eventos - Rua das Acácias, 456'
FROM ministerios m WHERE m.slug = 'mulheres'
ON CONFLICT DO NOTHING;

-- ============================================================
-- PGMs (Pequenos Grupos)
-- ============================================================
INSERT INTO pgms (nome_grupo, lider_pgm, endereco, link_maps, dia_semana, horario, ativo)
VALUES
(
  'PGM Família Santos',
  'Carlos Santos',
  'Rua das Palmeiras, 234 - Jardim América',
  'https://maps.google.com/?q=Rua+das+Palmeiras+234',
  'Terça-feira',
  '19:30',
  TRUE
),
(
  'PGM Esperança',
  'Ana Ferreira',
  'Av. Brasil, 789 - Centro',
  'https://maps.google.com/?q=Av+Brasil+789+Centro',
  'Quinta-feira',
  '20:00',
  TRUE
)
ON CONFLICT DO NOTHING;

-- Atribuir líder ao ministério de jovens
INSERT INTO lideres_ministerios (user_id, ministerio_id)
SELECT u.id, m.id
FROM users u, ministerios m
WHERE u.login = 'joao.lider' AND m.slug = 'jovens'
ON CONFLICT (user_id, ministerio_id) DO NOTHING;
