-- Dados iniciais para desenvolvimento local.
-- Usuário padrão: admin@controle.com.br / Contr013 (senha provisória, não usar em produção).

USE controle;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM agendamentos;
DELETE FROM servicos;
DELETE FROM profissionais;
DELETE FROM clientes;
DELETE FROM usuarios;

ALTER TABLE agendamentos AUTO_INCREMENT = 1;
ALTER TABLE servicos AUTO_INCREMENT = 1;
ALTER TABLE profissionais AUTO_INCREMENT = 1;
ALTER TABLE clientes AUTO_INCREMENT = 1;
ALTER TABLE usuarios AUTO_INCREMENT = 1;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO usuarios (nome, email, senha_hash, ativo) VALUES
('Administrador', 'admin@controle.com.br', '$2y$10$tQJiGX2yUUdlJXHklXPFCuA98vCVXoSuwVtb9cbfmAUs0BGwI1ML.', 1);

INSERT INTO profissionais (nome, ativo) VALUES
('Ana', 1),
('Carla', 1),
('Juliana', 1);

INSERT INTO servicos (nome, duracao_min, valor_padrao, ativo) VALUES
('Corte feminino', 60, 120.00, 1),
('Corte masculino', 30, 70.00, 1),
('Escova', 45, 85.00, 1);
