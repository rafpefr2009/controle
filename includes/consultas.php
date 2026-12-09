<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/horarios.php';

// Consultas e gravações compartilhadas pelas páginas do sistema.

function profissionais_ativos()
{
    return db()->query(
        'SELECT id, nome, ativo FROM profissionais WHERE ativo = 1 ORDER BY nome'
    )->fetchAll();
}

function profissionais_todos()
{
    return db()->query(
        'SELECT id, nome, ativo FROM profissionais ORDER BY nome'
    )->fetchAll();
}

function profissional_por_id($id)
{
    $consulta = db()->prepare('SELECT id, nome, ativo FROM profissionais WHERE id = :id LIMIT 1');
    $consulta->execute(array(':id' => (int) $id));

    $registro = $consulta->fetch();

    return $registro ? $registro : null;
}

// Profissionais ativos mais o profissional atual, mesmo inativo, para edição.
function profissionais_para_formulario($incluir_id = 0)
{
    $lista = profissionais_ativos();
    $incluir_id = (int) $incluir_id;

    if ($incluir_id > 0) {
        $atual = profissional_por_id($incluir_id);

        if ($atual !== null && (int) $atual['ativo'] !== 1) {
            $lista[] = $atual;
        }
    }

    return $lista;
}

// Profissionais ativos e quem já tem atendimento na data (histórico do dia).
function profissionais_do_dia($data)
{
    $consulta = db()->prepare(
        'SELECT DISTINCT p.id, p.nome, p.ativo
         FROM profissionais p
         LEFT JOIN agendamentos a ON a.profissional_id = p.id AND a.data = :data
         WHERE p.ativo = 1 OR a.id IS NOT NULL
         ORDER BY p.nome'
    );
    $consulta->execute(array(':data' => normalizar_data($data)));

    return $consulta->fetchAll();
}

function servicos_todos()
{
    return db()->query(
        'SELECT id, nome, duracao_min, valor_padrao, ativo FROM servicos ORDER BY nome'
    )->fetchAll();
}

function servicos_ativos()
{
    return db()->query(
        'SELECT id, nome, duracao_min, valor_padrao, ativo FROM servicos WHERE ativo = 1 ORDER BY nome'
    )->fetchAll();
}

function servico_por_id($id)
{
    $consulta = db()->prepare(
        'SELECT id, nome, duracao_min, valor_padrao, ativo FROM servicos WHERE id = :id LIMIT 1'
    );
    $consulta->execute(array(':id' => (int) $id));

    $registro = $consulta->fetch();

    return $registro ? $registro : null;
}

// Serviços ativos mais o serviço atual, mesmo inativo, para edição.
function servicos_para_formulario($incluir_id = 0)
{
    $lista = servicos_ativos();
    $incluir_id = (int) $incluir_id;

    if ($incluir_id > 0) {
        $atual = servico_por_id($incluir_id);

        if ($atual !== null && (int) $atual['ativo'] !== 1) {
            $lista[] = $atual;
        }
    }

    return $lista;
}

function agendamentos_do_dia($data)
{
    $consulta = db()->prepare(
        'SELECT a.*, p.nome AS profissional_nome, s.nome AS servico_nome
         FROM agendamentos a
         INNER JOIN profissionais p ON p.id = a.profissional_id
         INNER JOIN servicos s ON s.id = a.servico_id
         WHERE a.data = :data
         ORDER BY a.hora_inicio, a.id'
    );
    $consulta->execute(array(':data' => normalizar_data($data)));

    return $consulta->fetchAll();
}

function buscar_agendamento($id)
{
    $consulta = db()->prepare(
        'SELECT a.*, p.nome AS profissional_nome, s.nome AS servico_nome
         FROM agendamentos a
         INNER JOIN profissionais p ON p.id = a.profissional_id
         INNER JOIN servicos s ON s.id = a.servico_id
         WHERE a.id = :id LIMIT 1'
    );
    $consulta->execute(array(':id' => (int) $id));

    $registro = $consulta->fetch();

    return $registro ? $registro : null;
}

function buscar_cliente_por_id($id)
{
    $consulta = db()->prepare('SELECT * FROM clientes WHERE id = :id LIMIT 1');
    $consulta->execute(array(':id' => (int) $id));

    $registro = $consulta->fetch();

    return $registro ? $registro : null;
}

// IDs que o cliente pode ver: o próprio e seus dependentes diretos.
function clientes_visiveis_ids($cliente_id)
{
    $consulta = db()->prepare(
        'SELECT id FROM clientes WHERE id = :proprio OR responsavel_id = :responsavel ORDER BY id'
    );
    $consulta->execute(array(
        ':proprio' => (int) $cliente_id,
        ':responsavel' => (int) $cliente_id,
    ));

    $ids = array();
    foreach ($consulta->fetchAll() as $registro) {
        $ids[] = (int) $registro['id'];
    }

    return $ids;
}

function buscar_cliente_para_login($identificador)
{
    $consulta = db()->prepare(
        'SELECT id, nome, email, usuario, telefone, senha_hash, ativo
         FROM clientes
         WHERE email = :email OR usuario = :usuario
         LIMIT 1'
    );
    $consulta->execute(array(
        ':email' => (string) $identificador,
        ':usuario' => (string) $identificador,
    ));

    $registro = $consulta->fetch();

    return $registro ? $registro : null;
}

function email_cliente_em_uso($email, $ignorar_id = 0)
{
    $sql = 'SELECT id FROM clientes WHERE email = :email';
    $parametros = array(':email' => (string) $email);

    if ((int) $ignorar_id > 0) {
        $sql .= ' AND id <> :ignorar_id';
        $parametros[':ignorar_id'] = (int) $ignorar_id;
    }

    $sql .= ' LIMIT 1';

    $consulta = db()->prepare($sql);
    $consulta->execute($parametros);

    return (bool) $consulta->fetch();
}

function usuario_cliente_em_uso($usuario, $ignorar_id = 0)
{
    $sql = 'SELECT id FROM clientes WHERE usuario = :usuario';
    $parametros = array(':usuario' => (string) $usuario);

    if ((int) $ignorar_id > 0) {
        $sql .= ' AND id <> :ignorar_id';
        $parametros[':ignorar_id'] = (int) $ignorar_id;
    }

    $sql .= ' LIMIT 1';

    $consulta = db()->prepare($sql);
    $consulta->execute($parametros);

    return (bool) $consulta->fetch();
}

// Clientes ativos com o telefone informado (comparação por dígitos).
function clientes_por_telefone($telefone)
{
    $digitos = normalizar_telefone($telefone);

    if ($digitos === '') {
        return array();
    }

    $consulta = db()->prepare(
        "SELECT id, nome, telefone
         FROM clientes
         WHERE ativo = 1
           AND (
                REPLACE(REPLACE(REPLACE(REPLACE(telefone, '(', ''), ')', ''), '-', ''), ' ', '') = :telefone
                OR REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(telefone_secundario, ''), '(', ''), ')', ''), '-', ''), ' ', '') = :telefone_secundario
           )
         ORDER BY nome
         LIMIT 20"
    );
    $consulta->execute(array(
        ':telefone' => $digitos,
        ':telefone_secundario' => $digitos,
    ));

    return $consulta->fetchAll();
}

// Procura atendimento que sobreponha ou encoste no horário informado.
// Quando $bloquear é true, usa FOR UPDATE dentro da transação de gravação.
function buscar_conflito($data, $profissional_id, $hora_inicio, $duracao_min, $ignorar_id = 0, $bloquear = false)
{
    $inicio = minutos_para_hora(hora_para_minutos($hora_inicio)) . ':00';
    $fim = minutos_para_hora(hora_para_minutos($hora_inicio) + (int) $duracao_min) . ':00';

    $sql = "SELECT id
            FROM agendamentos
            WHERE profissional_id = :profissional_id
              AND data = :data
              AND status <> 'cancelado'
              AND hora_inicio <= :fim
              AND ADDTIME(hora_inicio, SEC_TO_TIME(duracao_min * 60)) >= :inicio";
    $parametros = array(
        ':profissional_id' => (int) $profissional_id,
        ':data' => normalizar_data($data),
        ':fim' => $fim,
        ':inicio' => $inicio,
    );

    if ((int) $ignorar_id > 0) {
        $sql .= ' AND id <> :ignorar_id';
        $parametros[':ignorar_id'] = (int) $ignorar_id;
    }

    $sql .= ' LIMIT 1';

    if ($bloquear) {
        $sql .= ' FOR UPDATE';
    }

    $consulta = db()->prepare($sql);
    $consulta->execute($parametros);

    $registro = $consulta->fetch();

    return $registro ? $registro : null;
}

// Cria o agendamento em transação: checa conflito e grava juntos.
// Retorna array('ok' => bool, 'id' => int, 'conflito' => bool).
function criar_agendamento($dados)
{
    $pdo = db();

    try {
        $pdo->beginTransaction();

        if (buscar_conflito(
            $dados['data'],
            $dados['profissional_id'],
            $dados['hora_inicio'],
            $dados['duracao_min'],
            0,
            true
        ) !== null) {
            $pdo->rollBack();
            return array('ok' => false, 'id' => 0, 'conflito' => true);
        }

        $consulta = $pdo->prepare(
            'INSERT INTO agendamentos
                (cliente_id, cliente_nome, cliente_telefone, profissional_id, servico_id,
                 data, hora_inicio, duracao_min, valor, observacoes, status, criado_por_usuario_id)
             VALUES
                (:cliente_id, :cliente_nome, :cliente_telefone, :profissional_id, :servico_id,
                 :data, :hora_inicio, :duracao_min, :valor, :observacoes, :status, :criado_por_usuario_id)'
        );
        $consulta->execute(array(
            ':cliente_id' => $dados['cliente_id'] !== null ? (int) $dados['cliente_id'] : null,
            ':cliente_nome' => (string) $dados['cliente_nome'],
            ':cliente_telefone' => $dados['cliente_telefone'] !== '' ? (string) $dados['cliente_telefone'] : null,
            ':profissional_id' => (int) $dados['profissional_id'],
            ':servico_id' => (int) $dados['servico_id'],
            ':data' => normalizar_data($dados['data']),
            ':hora_inicio' => (string) $dados['hora_inicio'],
            ':duracao_min' => (int) $dados['duracao_min'],
            ':valor' => number_format((float) $dados['valor'], 2, '.', ''),
            ':observacoes' => $dados['observacoes'] !== '' ? (string) $dados['observacoes'] : null,
            ':status' => 'agendado',
            ':criado_por_usuario_id' => $dados['criado_por_usuario_id'] !== null
                ? (int) $dados['criado_por_usuario_id']
                : null,
        ));

        $id = (int) $pdo->lastInsertId();
        $pdo->commit();

        return array('ok' => true, 'id' => $id, 'conflito' => false);
    } catch (Exception $erro) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $erro;
    }
}

// Atualiza o agendamento em transação, ignorando o próprio registro no conflito.
function atualizar_agendamento($id, $dados)
{
    $pdo = db();

    try {
        $pdo->beginTransaction();

        if (buscar_conflito(
            $dados['data'],
            $dados['profissional_id'],
            $dados['hora_inicio'],
            $dados['duracao_min'],
            (int) $id,
            true
        ) !== null) {
            $pdo->rollBack();
            return array('ok' => false, 'conflito' => true);
        }

        $consulta = $pdo->prepare(
            'UPDATE agendamentos
             SET cliente_id = :cliente_id,
                 cliente_nome = :cliente_nome,
                 cliente_telefone = :cliente_telefone,
                 profissional_id = :profissional_id,
                 servico_id = :servico_id,
                 data = :data,
                 hora_inicio = :hora_inicio,
                 duracao_min = :duracao_min,
                 valor = :valor,
                 observacoes = :observacoes
             WHERE id = :id'
        );
        $consulta->execute(array(
            ':cliente_id' => $dados['cliente_id'] !== null ? (int) $dados['cliente_id'] : null,
            ':cliente_nome' => (string) $dados['cliente_nome'],
            ':cliente_telefone' => $dados['cliente_telefone'] !== '' ? (string) $dados['cliente_telefone'] : null,
            ':profissional_id' => (int) $dados['profissional_id'],
            ':servico_id' => (int) $dados['servico_id'],
            ':data' => normalizar_data($dados['data']),
            ':hora_inicio' => (string) $dados['hora_inicio'],
            ':duracao_min' => (int) $dados['duracao_min'],
            ':valor' => number_format((float) $dados['valor'], 2, '.', ''),
            ':observacoes' => $dados['observacoes'] !== '' ? (string) $dados['observacoes'] : null,
            ':id' => (int) $id,
        ));

        $pdo->commit();

        return array('ok' => true, 'conflito' => false);
    } catch (Exception $erro) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $erro;
    }
}

function alterar_status_agendamento($id, $status)
{
    $permitidos = array('cancelado', 'realizado');

    if (!in_array($status, $permitidos, true)) {
        return false;
    }

    $consulta = db()->prepare(
        "UPDATE agendamentos SET status = :status WHERE id = :id AND status = 'agendado'"
    );
    $consulta->execute(array(
        ':status' => $status,
        ':id' => (int) $id,
    ));

    return $consulta->rowCount() > 0;
}

function criar_servico($nome, $duracao_min, $valor_padrao)
{
    $consulta = db()->prepare(
        'INSERT INTO servicos (nome, duracao_min, valor_padrao, ativo)
         VALUES (:nome, :duracao_min, :valor_padrao, 1)'
    );
    $consulta->execute(array(
        ':nome' => (string) $nome,
        ':duracao_min' => (int) $duracao_min,
        ':valor_padrao' => number_format((float) $valor_padrao, 2, '.', ''),
    ));

    return (int) db()->lastInsertId();
}

function atualizar_servico($id, $nome, $duracao_min, $valor_padrao)
{
    $consulta = db()->prepare(
        'UPDATE servicos
         SET nome = :nome, duracao_min = :duracao_min, valor_padrao = :valor_padrao
         WHERE id = :id'
    );
    $consulta->execute(array(
        ':nome' => (string) $nome,
        ':duracao_min' => (int) $duracao_min,
        ':valor_padrao' => number_format((float) $valor_padrao, 2, '.', ''),
        ':id' => (int) $id,
    ));

    return $consulta->rowCount() >= 0;
}

function definir_ativo_servico($id, $ativo)
{
    $consulta = db()->prepare('UPDATE servicos SET ativo = :ativo WHERE id = :id');
    $consulta->execute(array(
        ':ativo' => (int) $ativo === 1 ? 1 : 0,
        ':id' => (int) $id,
    ));

    return $consulta->rowCount() > 0;
}

// Histórico com filtros combinados. Datas vazias não limitam o período.
function historico_agendamentos($filtros)
{
    $sql = 'SELECT a.id, a.data, a.hora_inicio, a.duracao_min, a.cliente_nome, a.cliente_telefone,
                   a.valor, a.status, p.nome AS profissional_nome, s.nome AS servico_nome
            FROM agendamentos a
            INNER JOIN profissionais p ON p.id = a.profissional_id
            INNER JOIN servicos s ON s.id = a.servico_id
            WHERE 1 = 1';
    $parametros = array();

    if ($filtros['cliente'] !== '') {
        $sql .= ' AND a.cliente_nome LIKE :cliente';
        $parametros[':cliente'] = '%' . $filtros['cliente'] . '%';
    }

    if ((int) $filtros['profissional_id'] > 0) {
        $sql .= ' AND a.profissional_id = :profissional_id';
        $parametros[':profissional_id'] = (int) $filtros['profissional_id'];
    }

    if ($filtros['data_inicial'] !== '') {
        $sql .= ' AND a.data >= :data_inicial';
        $parametros[':data_inicial'] = $filtros['data_inicial'];
    }

    if ($filtros['data_final'] !== '') {
        $sql .= ' AND a.data <= :data_final';
        $parametros[':data_final'] = $filtros['data_final'];
    }

    if ($filtros['status'] !== '') {
        $sql .= ' AND a.status = :status';
        $parametros[':status'] = $filtros['status'];
    }

    $sql .= ' ORDER BY a.data DESC, a.hora_inicio DESC, a.id DESC';

    $consulta = db()->prepare($sql);
    $consulta->execute($parametros);

    return $consulta->fetchAll();
}
