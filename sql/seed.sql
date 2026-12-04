-- Dados iniciais para desenvolvimento local.
-- Senha provisória das duas recepcionistas: senha123 (não usar em produção).

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM agendamentos;
DELETE FROM servicos;
DELETE FROM profissionais;
DELETE FROM usuarios;

ALTER TABLE agendamentos AUTO_INCREMENT = 1;
ALTER TABLE servicos AUTO_INCREMENT = 1;
ALTER TABLE profissionais AUTO_INCREMENT = 1;
ALTER TABLE usuarios AUTO_INCREMENT = 1;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO usuarios (nome, usuario, senha_hash, ativo) VALUES
('Recepção', 'recepcao', '$2y$10$hf7CHgM3QHIEAns5pd5P5eeWx9fVVJB/mptrSebEPDtuRZ6r/3nnC', 1),
('Recepção 2', 'recepcao2', '$2y$10$OFnJH00bSAuW4Te3TJPgdeNl2T/j1vg52k7L3/WmOvtv8dau6Wfe2', 1);

INSERT INTO profissionais (nome, ativo) VALUES
('Ana', 1),
('Carla', 1),
('Juliana', 1);

INSERT INTO servicos (nome, duracao_min, valor_padrao, ativo) VALUES
('Corte feminino', 60, 120.00, 1),
('Corte masculino', 30, 70.00, 1),
('Escova', 45, 85.00, 1);
