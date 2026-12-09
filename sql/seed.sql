-- Dados iniciais para desenvolvimento local.
-- Usuário padrão: admin@controle.com.br / Contr013 (senha provisória, não usar em produção).
-- Clientes de demonstração: maria.teste@exemplo.local e rafa@exemplo.local / Cliente123.
-- ATENÇÃO: este arquivo apaga os dados das tabelas. Uso apenas local.

USE controle;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM codigos_verificacao;
DELETE FROM agendamentos;
DELETE FROM clientes;
DELETE FROM servicos;
DELETE FROM profissionais;
DELETE FROM usuarios;

ALTER TABLE codigos_verificacao AUTO_INCREMENT = 1;
ALTER TABLE agendamentos AUTO_INCREMENT = 1;
ALTER TABLE clientes AUTO_INCREMENT = 1;
ALTER TABLE servicos AUTO_INCREMENT = 1;
ALTER TABLE profissionais AUTO_INCREMENT = 1;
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
('Escova', 45, 85.00, 1),
('Penteado para evento', 90, 180.00, 0),
('Progressiva', 180, 250.00, 1),
('Selagem térmica', 120, 180.00, 1),
('Botox capilar', 120, 220.00, 1),
('Barba', 30, 50.00, 1),
('Barba + cabelo', 45, 100.00, 1),
('Barba + cabelo + sobrancelha', 60, 120.00, 1),
('Sobrancelha', 30, 40.00, 1);

INSERT INTO clientes
    (id, nome, email, usuario, telefone, senha_hash, alergias_restricoes, observacoes, responsavel_id, profissional_preferido_id, ativo)
VALUES
(1, 'Maria Teste', 'maria.teste@exemplo.local', 'maria.teste', '11912345678',
 '$2y$10$6We/AlFOIY3N14.DFWLAGO6ZCnWyhmeZ86XfNBv5oZwtiNzBYQ6ma',
 'Alergia a tintura com amônia.', 'Prefere atendimento pela manhã.', NULL, 1, 1),
(2, 'Rafael Pegrucci', 'rafa@exemplo.local', 'rafa', '11987654321',
 '$2y$10$6We/AlFOIY3N14.DFWLAGO6ZCnWyhmeZ86XfNBv5oZwtiNzBYQ6ma',
 NULL, NULL, NULL, 2, 1),
(3, 'Bia Teste', NULL, NULL, '11912345678', NULL,
 NULL, 'Dependente de Maria Teste.', 1, 1, 1);

-- Agenda de exemplo para o dia atual, útil para testar a tela.
INSERT INTO agendamentos
    (cliente_id, cliente_nome, cliente_telefone, profissional_id, servico_id, data, hora_inicio, duracao_min, valor, observacoes, status, criado_por_usuario_id)
VALUES
(1, 'Maria Teste', '11912345678', 1, 1, CURDATE(), '07:30:00', 60, 120.00, 'Primeiro atendimento do dia.', 'agendado', 1),
(2, 'Rafael Pegrucci', '11987654321', 1, 2, CURDATE(), '11:30:00', 30, 70.00, NULL, 'realizado', 1),
(NULL, 'João Prado', '11977775678', 2, 2, CURDATE(), '08:00:00', 30, 70.00, 'Atendimento avulso.', 'agendado', 1),
(3, 'Bia Teste', '11912345678', 2, 1, CURDATE(), '14:00:00', 60, 120.00, NULL, 'cancelado', 1),
(2, 'Rafael Pegrucci', '11987654321', 3, 3, CURDATE(), '10:00:00', 45, 85.00, NULL, 'agendado', 1);
