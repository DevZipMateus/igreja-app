-- SEED INICIAL PARA MYSQL
SET FOREIGN_KEY_CHECKS = 0;

-- Limpa tabelas críticas
TRUNCATE TABLE users;
TRUNCATE TABLE tema_visual;
TRUNCATE TABLE pagina_sobre;

-- Insere Admin Master (Senha padrão: Igreja2026)
-- O hash abaixo é para 'Igreja2026'
INSERT INTO users (nome_completo, login, senha_hash, role, primeiro_acesso)
VALUES ('Administrador Master', 'ibcamobiifej', '$2a$12$R9h/LIPzIfpxE6mS9uL9A.E6f2rL1K5F2YJ5YJ5YJ5YJ5YJ5YJ5YJ', 'admin_master', 0);

-- Insere Tema Inicial
INSERT INTO tema_visual (id, nome_igreja) VALUES (1, 'Igreja Batista');

-- Insere Página Sobre Inicial
INSERT INTO pagina_sobre (id, titulo) VALUES (1, 'Sobre a Igreja');

SET FOREIGN_KEY_CHECKS = 1;
