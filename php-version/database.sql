-- ============================================================
-- SCHEMA ATUALIZADO PARA IMAGENS NO BANCO (BASE64)
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Usuários (foto_url agora é LONGTEXT)
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome_completo VARCHAR(255) NOT NULL,
  telefone VARCHAR(20),
  login VARCHAR(100) NOT NULL UNIQUE,
  senha_hash VARCHAR(255) NOT NULL,
  senha_visivel TEXT,
  role ENUM('admin_master', 'lider', 'membro') NOT NULL DEFAULT 'membro',
  primeiro_acesso BOOLEAN DEFAULT TRUE,
  foto_url LONGTEXT, -- Imagem em Base64
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Ministérios (imagem_capa agora é LONGTEXT)
CREATE TABLE IF NOT EXISTS ministerios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  descricao TEXT,
  imagem_capa LONGTEXT, -- Imagem em Base64
  slug VARCHAR(120) NOT NULL UNIQUE,
  ativo BOOLEAN DEFAULT TRUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Agendas (imagem_url agora é LONGTEXT)
CREATE TABLE IF NOT EXISTS agendas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ministerio_id INT,
  titulo VARCHAR(200) NOT NULL,
  descricao TEXT,
  data_evento DATETIME NOT NULL,
  local_evento VARCHAR(255),
  imagem_url LONGTEXT, -- Imagem em Base64
  valor VARCHAR(50),
  vestimenta VARCHAR(100),
  o_que_levar TEXT,
  link_inscricao VARCHAR(255),
  extras JSON,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_agenda_min FOREIGN KEY (ministerio_id) REFERENCES ministerios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Banners (imagem_url agora é LONGTEXT)
CREATE TABLE IF NOT EXISTS banners (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(200),
  descricao TEXT,
  imagem_url LONGTEXT NOT NULL, -- Imagem em Base64
  link_url VARCHAR(255),
  ordem INT DEFAULT 0,
  ativo BOOLEAN DEFAULT TRUE,
  data_evento DATETIME,
  local_evento VARCHAR(255),
  valor VARCHAR(50),
  vestimenta VARCHAR(100),
  o_que_levar TEXT,
  link_inscricao VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Página Sobre (imagem_url e galeria com LONGTEXT)
CREATE TABLE IF NOT EXISTS pagina_sobre (
  id INT PRIMARY KEY,
  titulo VARCHAR(200) NOT NULL DEFAULT 'Sobre a Igreja',
  subtitulo TEXT,
  historia TEXT,
  missao TEXT,
  visao TEXT,
  valores TEXT,
  endereco VARCHAR(255),
  telefone VARCHAR(255),
  email VARCHAR(255),
  instagram VARCHAR(255),
  facebook VARCHAR(255),
  youtube VARCHAR(255),
  imagem_url LONGTEXT,
  galeria JSON, -- Array de LONGTEXTs
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Tema Visual (logo_url, login_bg_url, section_bg_url como LONGTEXT)
CREATE TABLE IF NOT EXISTS tema_visual (
  id INT PRIMARY KEY,
  bg VARCHAR(20) DEFAULT '#F8FAFC',
  header VARCHAR(20) DEFAULT '#FFFFFF',
  header_text VARCHAR(20) DEFAULT '#1E3A8A',
  primary_color VARCHAR(20) DEFAULT '#1D4ED8',
  primary_text VARCHAR(20) DEFAULT '#FFFFFF',
  card VARCHAR(20) DEFAULT '#FFFFFF',
  border_color VARCHAR(20) DEFAULT '#E2E8F0',
  accent VARCHAR(20) DEFAULT '#F59E0B',
  text_color VARCHAR(20) DEFAULT '#1E293B',
  text_muted VARCHAR(20) DEFAULT '#64748B',
  logo_url LONGTEXT,
  nome_igreja VARCHAR(150),
  exibir_nome BOOLEAN DEFAULT TRUE,
  login_bg_url LONGTEXT,
  login_bg_color VARCHAR(20) DEFAULT '#1E3A8A',
  section_bg_color VARCHAR(20),
  section_bg_url LONGTEXT,
  section_text_color VARCHAR(20) DEFAULT '#FFFFFF',
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Mantém as outras tabelas (PGMs, Audit, Lideres) como estavam...
CREATE TABLE IF NOT EXISTS pgms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome_grupo VARCHAR(150) NOT NULL,
  lider_pgm VARCHAR(150),
  endereco VARCHAR(255),
  link_maps VARCHAR(255),
  dia_semana VARCHAR(20),
  horario TIME,
  ativo BOOLEAN DEFAULT TRUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS lideres_ministerios (
  user_id INT,
  ministerio_id INT,
  PRIMARY KEY (user_id, ministerio_id),
  CONSTRAINT fk_lider_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_lider_min FOREIGN KEY (ministerio_id) REFERENCES ministerios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
