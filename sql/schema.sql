-- Estrutura do banco local do AgendaSalão.
-- ATENÇÃO: recria as tabelas e apaga os dados existentes. Uso apenas local.
-- Para atualizar um banco que já tem dados, use sql/migracao_v2.sql.

CREATE DATABASE IF NOT EXISTS controle
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE controle;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS codigos_verificacao;
DROP TABLE IF EXISTS agendamentos;
DROP TABLE IF EXISTS servicos;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS profissionais;
DROP TABLE IF EXISTS usuarios;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE usuarios (
    id INT NOT NULL AUTO_INCREMENT,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL,
    senha_hash VARCHAR(255) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE profissionais (
    id INT NOT NULL AUTO_INCREMENT,
    nome VARCHAR(120) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE servicos (
    id INT NOT NULL AUTO_INCREMENT,
    nome VARCHAR(120) NOT NULL,
    duracao_min INT NOT NULL,
    valor_padrao DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT ck_servicos_duracao CHECK (duracao_min > 0),
    CONSTRAINT ck_servicos_valor CHECK (valor_padrao >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE clientes (
    id INT NOT NULL AUTO_INCREMENT,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(160) NULL,
    usuario VARCHAR(60) NULL,
    telefone VARCHAR(30) NOT NULL,
    telefone_secundario VARCHAR(30) NULL,
    senha_hash VARCHAR(255) NULL,
    alergias_restricoes TEXT NULL,
    observacoes TEXT NULL,
    anotacoes_internas TEXT NULL,
    responsavel_id INT NULL,
    profissional_preferido_id INT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_clientes_email (email),
    UNIQUE KEY uk_clientes_usuario (usuario),
    KEY idx_clientes_telefone (telefone),
    KEY idx_clientes_responsavel (responsavel_id),
    KEY idx_clientes_profissional_preferido (profissional_preferido_id),
    CONSTRAINT fk_clientes_responsavel
        FOREIGN KEY (responsavel_id) REFERENCES clientes (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_clientes_profissional_preferido
        FOREIGN KEY (profissional_preferido_id) REFERENCES profissionais (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT ck_clientes_acesso
        CHECK (
            (email IS NULL AND senha_hash IS NULL)
            OR (email IS NOT NULL AND senha_hash IS NOT NULL)
        ),
    CONSTRAINT ck_clientes_identidade
        CHECK (email IS NOT NULL OR responsavel_id IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE agendamentos (
    id INT NOT NULL AUTO_INCREMENT,
    cliente_id INT NULL,
    cliente_nome VARCHAR(120) NOT NULL,
    cliente_telefone VARCHAR(30) NULL,
    profissional_id INT NOT NULL,
    servico_id INT NOT NULL,
    data DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    duracao_min INT NOT NULL,
    valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    observacoes TEXT NULL,
    status ENUM('agendado', 'realizado', 'cancelado') NOT NULL DEFAULT 'agendado',
    criado_por_usuario_id INT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_agendamentos_data_profissional (data, profissional_id),
    KEY idx_agendamentos_status (status),
    KEY idx_agendamentos_cliente (cliente_id, data),
    KEY idx_agendamentos_criado_por (criado_por_usuario_id),
    CONSTRAINT fk_agendamentos_cliente
        FOREIGN KEY (cliente_id) REFERENCES clientes (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_agendamentos_profissional
        FOREIGN KEY (profissional_id) REFERENCES profissionais (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_agendamentos_servico
        FOREIGN KEY (servico_id) REFERENCES servicos (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_agendamentos_criado_por
        FOREIGN KEY (criado_por_usuario_id) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT ck_agendamentos_duracao CHECK (duracao_min > 0),
    CONSTRAINT ck_agendamentos_valor CHECK (valor >= 0),
    CONSTRAINT ck_agendamentos_horario
        CHECK (hora_inicio >= '07:00:00' AND hora_inicio < '20:00:00')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE codigos_verificacao (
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
