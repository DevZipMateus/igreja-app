-- ============================================================
-- Estrutura do Banco de Dados Completa para MySQL (Hostinger)
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Tabela de Usuários
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome_completo VARCHAR(255) NOT NULL,
  telefone VARCHAR(20),
  login VARCHAR(100) NOT NULL UNIQUE,
  senha_hash VARCHAR(255) NOT NULL,
  senha_visivel VARCHAR(255),
  role ENUM('admin_master', 'lider', 'membro') NOT NULL DEFAULT 'membro',
  primeiro_acesso BOOLEAN DEFAULT TRUE,
  foto_url VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de Ministérios
CREATE TABLE IF NOT EXISTS ministerios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  descricao TEXT,
  imagem_capa VARCHAR(255),
  slug VARCHAR(120) NOT NULL UNIQUE,
  ativo BOOLEAN DEFAULT TRUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de Agendas / Eventos
CREATE TABLE IF NOT EXISTS agendas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ministerio_id INT,
  titulo VARCHAR(200) NOT NULL,
  descricao TEXT,
  data_evento DATETIME NOT NULL,
  local_evento VARCHAR(255),
  imagem_url VARCHAR(255),
  valor VARCHAR(50),
  vestimenta VARCHAR(100),
  o_que_levar TEXT,
  link_inscricao VARCHAR(255),
  extras JSON,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ministerio_id) REFERENCES ministerios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de Pequenos Grupos (PGMs)
CREATE TABLE IF NOT EXISTS pgms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome_grupo VARCHAR(150) NOT NULL,
  lider_pgm VARCHAR(150),
  endereco VARCHAR(255),
  link_maps VARCHAR(255),
  dia_semana VARCHAR(20),
  horario VARCHAR(20),
  ativo BOOLEAN DEFAULT TRUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de Banners do Carrossel (Home)
CREATE TABLE IF NOT EXISTS banners (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(200),
  descricao TEXT,
  imagem_url VARCHAR(255) NOT NULL,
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

-- Tabela de Configurações da Página Sobre
CREATE TABLE IF NOT EXISTS pagina_sobre (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(200) NOT NULL DEFAULT 'Nossa História',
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
  imagem_url VARCHAR(255),
  galeria JSON,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de Aparência (Tema Visual)
CREATE TABLE IF NOT EXISTS tema_visual (
  id INT AUTO_INCREMENT PRIMARY KEY,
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
  logo_url VARCHAR(255),
  nome_igreja VARCHAR(150),
  exibir_nome BOOLEAN DEFAULT TRUE,
  login_bg_url VARCHAR(255),
  section_bg_color VARCHAR(20),
  section_bg_url VARCHAR(255),
  section_text_color VARCHAR(20) DEFAULT '#FFFFFF',
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de Logs de Auditoria
CREATE TABLE IF NOT EXISTS audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  action VARCHAR(50) NOT NULL,
  user_id VARCHAR(50),
  user_login VARCHAR(100),
  target VARCHAR(100),
  meta JSON,
  ip VARCHAR(45),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de Relacionamento Líder-Ministério
CREATE TABLE IF NOT EXISTS lideres_ministerio (
  user_id INT,
  ministerio_id INT,
  PRIMARY KEY (user_id, ministerio_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (ministerio_id) REFERENCES ministerios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
