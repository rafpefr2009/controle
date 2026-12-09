-- Migração NÃO destrutiva do banco `controle` para o modelo v2.
-- Preserva as clientes já cadastradas e os agendamentos existentes.
-- Execute uma única vez em um banco criado com o schema antigo.

USE controle;

SET NAMES utf8mb4;

-- ---------------------------------------------------------------
-- clientes: novos campos, login por e-mail e telefone obrigatório
-- ---------------------------------------------------------------
ALTER TABLE clientes
    MODIFY COLUMN usuario VARCHAR(60) NULL,
    MODIFY COLUMN senha_hash VARCHAR(255) NULL,
    ADD COLUMN email VARCHAR(160) NULL AFTER nome,
    ADD COLUMN telefone_secundario VARCHAR(30) NULL AFTER telefone,
    ADD COLUMN alergias_restricoes TEXT NULL AFTER senha_hash,
    ADD COLUMN observacoes TEXT NULL AFTER alergias_restricoes,
    ADD COLUMN anotacoes_internas TEXT NULL AFTER observacoes,
    ADD COLUMN responsavel_id INT NULL AFTER anotacoes_internas,
    ADD COLUMN profissional_preferido_id INT NULL AFTER responsavel_id,
    ADD COLUMN atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER criado_em;

-- Telefones passam a ser guardados apenas com dígitos.
UPDATE clientes
SET telefone = REPLACE(REPLACE(REPLACE(REPLACE(telefone, '(', ''), ')', ''), '-', ''), ' ', '')
WHERE telefone IS NOT NULL;

-- E-mail derivado do usuário antigo, preservando o login legado.
UPDATE clientes
SET email = CONCAT(usuario, '@exemplo.local')
WHERE (email IS NULL OR email = '') AND usuario IS NOT NULL AND usuario <> '';

ALTER TABLE clientes
    MODIFY COLUMN telefone VARCHAR(30) NOT NULL,
    ADD UNIQUE KEY uk_clientes_email (email),
    ADD KEY idx_clientes_telefone (telefone),
    ADD KEY idx_clientes_responsavel (responsavel_id),
    ADD KEY idx_clientes_profissional_preferido (profissional_preferido_id),
    ADD CONSTRAINT fk_clientes_responsavel
        FOREIGN KEY (responsavel_id) REFERENCES clientes (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    ADD CONSTRAINT fk_clientes_profissional_preferido
        FOREIGN KEY (profissional_preferido_id) REFERENCES profissionais (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    ADD CONSTRAINT ck_clientes_acesso
        CHECK (
            (email IS NULL AND senha_hash IS NULL)
            OR (email IS NOT NULL AND senha_hash IS NOT NULL)
        ),
    ADD CONSTRAINT ck_clientes_identidade
        CHECK (email IS NOT NULL OR responsavel_id IS NOT NULL);

-- ---------------------------------------------------------------
-- agendamentos: vínculo opcional com cliente e cópia de nome/telefone
-- ---------------------------------------------------------------
ALTER TABLE agendamentos
    CHANGE COLUMN cliente cliente_nome VARCHAR(120) NOT NULL,
    CHANGE COLUMN telefone cliente_telefone VARCHAR(30) NULL,
    ADD COLUMN cliente_id INT NULL AFTER id,
    ADD COLUMN criado_por_usuario_id INT NULL AFTER status;

ALTER TABLE agendamentos
    ADD KEY idx_agendamentos_cliente (cliente_id, data),
    ADD KEY idx_agendamentos_criado_por (criado_por_usuario_id),
    ADD CONSTRAINT fk_agendamentos_cliente
        FOREIGN KEY (cliente_id) REFERENCES clientes (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    ADD CONSTRAINT fk_agendamentos_criado_por
        FOREIGN KEY (criado_por_usuario_id) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    ADD CONSTRAINT ck_agendamentos_duracao CHECK (duracao_min > 0),
    ADD CONSTRAINT ck_agendamentos_valor CHECK (valor >= 0),
    ADD CONSTRAINT ck_agendamentos_horario
        CHECK (hora_inicio >= '07:00:00' AND hora_inicio < '20:00:00');

-- ---------------------------------------------------------------
-- servicos: atualizado_em e CHECKs
-- ---------------------------------------------------------------
ALTER TABLE servicos
    ADD COLUMN atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER criado_em,
    ADD CONSTRAINT ck_servicos_duracao CHECK (duracao_min > 0),
    ADD CONSTRAINT ck_servicos_valor CHECK (valor_padrao >= 0);

-- ---------------------------------------------------------------
-- catálogo: adiciona apenas os serviços que ainda não existem
-- ---------------------------------------------------------------
INSERT INTO servicos (nome, duracao_min, valor_padrao, ativo)
SELECT 'Penteado para evento', 90, 180.00, 0
WHERE NOT EXISTS (SELECT 1 FROM servicos WHERE nome = 'Penteado para evento');

INSERT INTO servicos (nome, duracao_min, valor_padrao, ativo)
SELECT 'Progressiva', 180, 250.00, 1
WHERE NOT EXISTS (SELECT 1 FROM servicos WHERE nome = 'Progressiva');

INSERT INTO servicos (nome, duracao_min, valor_padrao, ativo)
SELECT 'Selagem térmica', 120, 180.00, 1
WHERE NOT EXISTS (SELECT 1 FROM servicos WHERE nome = 'Selagem térmica');

INSERT INTO servicos (nome, duracao_min, valor_padrao, ativo)
SELECT 'Botox capilar', 120, 220.00, 1
WHERE NOT EXISTS (SELECT 1 FROM servicos WHERE nome = 'Botox capilar');

INSERT INTO servicos (nome, duracao_min, valor_padrao, ativo)
SELECT 'Barba', 30, 50.00, 1
WHERE NOT EXISTS (SELECT 1 FROM servicos WHERE nome = 'Barba');

INSERT INTO servicos (nome, duracao_min, valor_padrao, ativo)
SELECT 'Barba + cabelo', 45, 100.00, 1
WHERE NOT EXISTS (SELECT 1 FROM servicos WHERE nome = 'Barba + cabelo');

INSERT INTO servicos (nome, duracao_min, valor_padrao, ativo)
SELECT 'Barba + cabelo + sobrancelha', 60, 120.00, 1
WHERE NOT EXISTS (SELECT 1 FROM servicos WHERE nome = 'Barba + cabelo + sobrancelha');

INSERT INTO servicos (nome, duracao_min, valor_padrao, ativo)
SELECT 'Sobrancelha', 30, 40.00, 1
WHERE NOT EXISTS (SELECT 1 FROM servicos WHERE nome = 'Sobrancelha');

-- ---------------------------------------------------------------
-- códigos de reativação por e-mail
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS codigos_verificacao (
    id INT NOT NULL AUTO_INCREMENT,
    cliente_id INT NOT NULL,
    codigo_hash VARCHAR(255) NOT NULL,
    expira_em DATETIME NOT NULL,
    usado_em DATETIME NULL,
    tentativas TINYINT UNSIGNED NOT NULL DEFAULT 0,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_codigos_cliente (cliente_id, usado_em),
    CONSTRAINT fk_codigos_cliente
        FOREIGN KEY (cliente_id) REFERENCES clientes (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
