-- ============================================================
-- Dados iniciais (MySQL) - Igreja App
-- ============================================================

SET NAMES utf8mb4;

-- Usuários Padrão
INSERT INTO users (nome_completo, telefone, login, senha_hash, role, primeiro_acesso)
VALUES 
('Administrador Master', '(11) 99999-0000', 'ibcamobiifej', '$2a$12$ccNqsxcj8vEcOYVu9mTpBecluqM0PKro63BbGe.qpiB4lpyB3tROO', 'admin_master', 0),
('Davi Kotz', '(11) 90000-0000', 'hztdavi', '$2a$12$kf5fTEwXInRCl28v4O0vCuXp8eJ44MOyuuopPbexDvXKlloQdgPKW', 'admin_master', 0),
('João Silva (Líder)', '(11) 98888-1111', 'joao.lider', '$2b$12$aA10Zd1zdl/Ep1vnhHcdfOV3k8raSemh/4LRu29n5hABAffAyH2Gy', 'lider', 1);

-- Tema Inicial
INSERT INTO tema_visual (id, bg, header, header_text, primary_color, primary_text, card, border_color, accent, text_color, text_muted, exibir_nome, section_text_color)
VALUES (1, '#F8FAFC', '#FFFFFF', '#1E3A8A', '#1D4ED8', '#FFFFFF', '#FFFFFF', '#E2E8F0', '#F59E0B', '#1E293B', '#64748B', 1, '#FFFFFF');

-- Página Sobre
INSERT INTO pagina_sobre (id, titulo, subtitulo, historia)
VALUES (1, 'Nossa Igreja', 'Uma família para pertencer', 'Fundada com o propósito de levar o amor de Cristo...');

-- Ministérios de Exemplo
INSERT INTO ministerios (nome, slug, descricao, imagem_capa)
VALUES 
('Ministério de Jovens', 'jovens', 'Espaço para juventude.', 'https://images.unsplash.com/photo-1529156069898-49953e39b3ac?w=800'),
('PGMs', 'pgms', 'Pequenos Grupos Multiplicadores.', 'https://images.unsplash.com/photo-1517048676732-d65bc937f952?w=800');
