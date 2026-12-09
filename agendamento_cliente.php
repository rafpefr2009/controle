<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

// Sem cadastro/login não existe ação de agendamento.
if (isset($_GET['visitante']) && $_GET['visitante'] === '1') {
    redirecionar('agenda_cliente.php?visitante=1');
}

// Agendamento é uma ação interna: exige cliente autenticado.
exigir_login_cliente();
$cliente = cliente_logado();
$cliente_db = buscar_cliente_por_id($cliente['id']);

if ($cliente_db === null || (int) $cliente_db['ativo'] !== 1) {
    sair();
    redirecionar('login_cliente.php');
}

$profissionais = profissionais_ativos();
$servicos = servicos_ativos();

$data = normalizar_data(isset($_POST['data']) ? $_POST['data'] : (isset($_GET['data']) ? $_GET['data'] : data_referencia()));

$profissional_padrao = 0;
if ($cliente_db['profissional_preferido_id'] !== null) {
    $profissional_padrao = (int) $cliente_db['profissional_preferido_id'];
}

$profissional_id = isset($_POST['profissional_id'])
    ? (int) $_POST['profissional_id']
    : (isset($_GET['profissional']) ? (int) $_GET['profissional'] : $profissional_padrao);
$servico_id = isset($_POST['servico_id'])
    ? (int) $_POST['servico_id']
    : (isset($_GET['servico']) ? (int) $_GET['servico'] : 0);

// Valida a seleção contra a lista de ativos; sem seleção, usa o primeiro.
$ids_profissionais = array();
foreach ($profissionais as $profissional) {
    $ids_profissionais[] = (int) $profissional['id'];
}
if (!in_array($profissional_id, $ids_profissionais, true)) {
    $profissional_id = count($ids_profissionais) > 0 ? $ids_profissionais[0] : 0;
}

$ids_servicos = array();
foreach ($servicos as $opcao) {
    $ids_servicos[] = (int) $opcao['id'];
}
if (!in_array($servico_id, $ids_servicos, true)) {
    $servico_id = count($ids_servicos) > 0 ? $ids_servicos[0] : 0;
}

$servico = $servico_id > 0 ? servico_por_id($servico_id) : null;
$duracao = $servico !== null ? (int) $servico['duracao_min'] : 0;
$valor = $servico !== null ? (float) $servico['valor_padrao'] : 0.0;

$erros = array();
$aviso = '';
$hora_informada = isset($_POST['hora_inicio'])
    ? trim((string) $_POST['hora_inicio'])
    : (isset($_GET['hora']) ? trim((string) $_GET['hora']) : '');
$observacoes = isset($_POST['observacoes']) ? trim((string) $_POST['observacoes']) : '';
$hora = $hora_informada;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();

    if ($servico === null) {
        $erros[] = 'Escolha um serviço válido.';
    }

    $profissional = $profissional_id > 0 ? profissional_por_id($profissional_id) : null;
    if ($profissional === null || (int) $profissional['ativo'] !== 1) {
        $erros[] = 'Escolha um profissional válido.';
    }

    if ($data === '' || normalizar_data($data) !== $data) {
        $erros[] = 'Informe uma data válida.';
    }

    if (!hora_valida($hora)) {
        $erros[] = 'Escolha um horário de início válido.';
    } elseif (hora_para_minutos($hora) % INTERVALO_MINUTOS !== 0) {
        $erros[] = 'Escolha um horário em intervalos de 30 minutos.';
    }

    if (count($erros) === 0) {
        $erro_expediente = validar_expediente($hora, $duracao);
        if ($erro_expediente !== '') {
            $erros[] = $erro_expediente;
        }
    }

    if (count($erros) === 0) {
        try {
            $resultado = criar_agendamento(array(
                'cliente_id' => (int) $cliente_db['id'],
                'cliente_nome' => (string) $cliente_db['nome'],
                'cliente_telefone' => (string) $cliente_db['telefone'],
                'profissional_id' => $profissional_id,
                'servico_id' => $servico_id,
                'data' => $data,
                'hora_inicio' => $hora,
                'duracao_min' => $duracao,
                'valor' => $valor,
                'observacoes' => $observacoes,
                'criado_por_usuario_id' => null,
            ));

            if ($resultado['ok']) {
                redirecionar('agenda_cliente.php?data=' . urlencode($data) . '&agendado=1');
            }

            $erros[] = 'Conflito de horário: já existe atendimento que sobrepõe ou encosta nesse intervalo. Escolha um dos horários livres.';
        } catch (PDOException $erro) {
            error_log('Falha ao criar agendamento do cliente: ' . $erro->getMessage());
            $erros[] = 'Não foi possível registrar o agendamento. Tente novamente.';
        }
    }
}

$agendamentos = agendamentos_do_dia($data);
$livres = $profissional_id > 0 && $duracao > 0
    ? horarios_livres($agendamentos, $profissional_id, $duracao)
    : array();

$hora_invalida = $hora !== '' && !in_array($hora, $livres, true);
if ($hora_invalida && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $hora = '';
}

$data_link = urlencode($data);
$voltar = 'agenda_cliente.php?data=' . $data_link;
$profissional_nome = '';
foreach ($profissionais as $profissional) {
    if ((int) $profissional['id'] === $profissional_id) {
        $profissional_nome = $profissional['nome'];
        break;
    }
}

$titulo_pagina = 'Novo agendamento — AgendaSalão';
$menu_tipo = 'cliente';
$menu_ativo = 'agendamento';
require_once __DIR__ . '/includes/header.php';
?>

<main id="conteudo" class="conteudo">
    <div class="container">
        <header class="pagina-cabecalho">
            <div>
                <h1>Novo agendamento</h1>
                <p>Cliente identificado: <?php echo e($cliente_db['nome']); ?> · <?php echo e(data_exibicao($data)); ?></p>
            </div>
            <a class="btn btn-secundario" href="<?php echo e($voltar); ?>">Voltar à agenda</a>
        </header>

        <div class="mensagem-aviso" role="note">
            <p>
                Agendamentos só podem ser feitos por clientes cadastrados.
                Expediente das 07:00 às 20:00, com almoço das 12:00 às 14:00.
                O último início pela manhã depende da duração do serviço;
                a tarde recomeça às 14:00. Horários ocupados ou que encostam
                em outro atendimento são recusados.
            </p>
        </div>

        <?php if (count($erros) > 0): ?>
            <div class="mensagem-erro" role="alert">
                <?php foreach ($erros as $erro): ?>
                    <p><?php echo e($erro); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($hora_invalida && $_SERVER['REQUEST_METHOD'] !== 'POST'): ?>
            <div class="mensagem-erro" role="alert">
                <p>Horário ocupado ou fora da duração do serviço. Escolha um dos horários livres listados abaixo.</p>
            </div>
        <?php endif; ?>

        <?php if (count($profissionais) === 0 || count($servicos) === 0): ?>
            <div class="mensagem-erro" role="alert">
                <p>Não há profissionais ou serviços ativos no momento. Tente novamente mais tarde.</p>
            </div>
        <?php else: ?>
            <form class="form-profissional no-print" method="get" action="agendamento_cliente.php">
                <input type="hidden" name="data" value="<?php echo e($data); ?>">
                <label class="label-text" for="campo-profissional-selecao">Ver horários de</label>
                <select class="input" id="campo-profissional-selecao" name="profissional">
                    <?php foreach ($profissionais as $profissional): ?>
                        <option value="<?php echo (int) $profissional['id']; ?>"<?php echo (int) $profissional['id'] === $profissional_id ? ' selected' : ''; ?>>
                            <?php echo e($profissional['nome']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label class="label-text" for="campoServicoConsulta">Serviço</label>
                <select class="input" id="campoServicoConsulta" name="servico">
                    <?php foreach ($servicos as $opcao): ?>
                        <option value="<?php echo (int) $opcao['id']; ?>"<?php echo (int) $opcao['id'] === $servico_id ? ' selected' : ''; ?>>
                            <?php echo e($opcao['nome'] . ' · ' . (int) $opcao['duracao_min'] . ' min'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-secundario btn-pequeno" type="submit">Atualizar horários</button>
            </form>

            <div class="cliente-agendamento-grade">
                <form class="formulario" method="post" action="agendamento_cliente.php" data-validar>
                    <?php echo csrf_campo(); ?>
                    <input type="hidden" name="data" value="<?php echo e($data); ?>">

                    <div class="form-linha">
                        <div class="form-campo">
                            <label class="label-text" for="campo-cliente-cliente">Cliente</label>
                            <input class="input" id="campo-cliente-cliente" name="cliente" type="text"
                                   value="<?php echo e($cliente_db['nome']); ?>" readonly aria-describedby="ajuda-cliente-cliente">
                            <p class="campo-ajuda" id="ajuda-cliente-cliente">Seu cadastro foi identificado automaticamente.</p>
                        </div>
                        <div class="form-campo">
                            <label class="label-text" for="campo-telefone-cliente">Telefone</label>
                            <input class="input" id="campo-telefone-cliente" name="telefone" type="tel"
                                   value="<?php echo e(formatar_telefone($cliente_db['telefone'])); ?>" readonly>
                        </div>
                    </div>

                    <div class="form-linha">
                        <div class="form-campo">
                            <label class="label-text" for="campo-profissional-cliente">Profissional</label>
                            <select class="input" id="campo-profissional-cliente" name="profissional_id">
                                <?php foreach ($profissionais as $profissional): ?>
                                    <option value="<?php echo (int) $profissional['id']; ?>"<?php echo (int) $profissional['id'] === $profissional_id ? ' selected' : ''; ?>>
                                        <?php echo e($profissional['nome']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-campo">
                            <label class="label-text" for="campoServico">Serviço</label>
                            <select class="input" id="campoServico" name="servico_id" required>
                                <?php foreach ($servicos as $opcao): ?>
                                    <option value="<?php echo (int) $opcao['id']; ?>"
                                            data-duracao="<?php echo (int) $opcao['duracao_min']; ?>"
                                            data-valor="<?php echo e(number_format((float) $opcao['valor_padrao'], 2, '.', '')); ?>"<?php echo (int) $opcao['id'] === $servico_id ? ' selected' : ''; ?>>
                                        <?php echo e($opcao['nome'] . ' · ' . (int) $opcao['duracao_min'] . ' min · R$ ' . number_format((float) $opcao['valor_padrao'], 2, ',', '.')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="campo-ajuda">Duração e valor vêm do serviço cadastrado.</p>
                        </div>
                    </div>

                    <div class="form-linha">
                        <div class="form-campo">
                            <label class="label-text" for="campo-data-cliente">Data</label>
                            <input class="input" id="campo-data-cliente" name="data" type="date"
                                   value="<?php echo e($data); ?>" required>
                        </div>
                        <div class="form-campo">
                            <label class="label-text" for="campoHoraInicio">Hora de início</label>
                            <input class="input" id="campoHoraInicio" name="hora_inicio" type="time"
                                   value="<?php echo e($hora); ?>" step="1800" required
                                   aria-describedby="ajuda-hora-cliente">
                            <p class="campo-ajuda" id="ajuda-hora-cliente">Escolha um horário livre da lista ao lado.</p>
                        </div>
                    </div>

                    <div class="form-linha">
                        <div class="form-campo">
                            <label class="label-text" for="campoDuracao">Duração (min)</label>
                            <input class="input" id="campoDuracao" name="duracao_min" type="number"
                                   value="<?php echo (int) $duracao; ?>" readonly>
                        </div>
                        <div class="form-campo">
                            <label class="label-text" for="campoValor">Valor (R$)</label>
                            <input class="input" id="campoValor" name="valor" type="number"
                                   value="<?php echo e(number_format($valor, 2, '.', '')); ?>" readonly>
                        </div>
                    </div>

                    <div class="form-campo">
                        <label class="label-text" for="campo-observacoes-cliente">Observações</label>
                        <textarea class="input" id="campo-observacoes-cliente" name="observacoes" rows="3"
                                  placeholder="Ex.: prefiro ser atendida no início da tarde"><?php echo e($observacoes); ?></textarea>
                    </div>

                    <div class="form-rodape">
                        <button class="btn btn-primario" type="submit">Confirmar agendamento</button>
                        <a class="btn btn-secundario" href="<?php echo e($voltar); ?>">Cancelar</a>
                    </div>
                </form>

                <aside class="card cliente-livres" aria-labelledby="titulo-livres-cliente">
                    <div class="card-body">
                        <h2 id="titulo-livres-cliente">Horários livres</h2>
                        <p>
                            Profissional: <strong><?php echo e($profissional_nome); ?></strong>
                            · serviço: <strong><?php echo e($servico !== null ? $servico['nome'] : '—'); ?></strong>
                            · <strong><?php echo (int) $duracao; ?> min</strong>
                        </p>
                        <p>
                            <?php if ($duracao === 30): ?>
                                Último início da manhã: 11:30. Retorno às 14:00.
                            <?php else: ?>
                                O atendimento precisa terminar até 12:00; a tarde começa às 14:00.
                            <?php endif; ?>
                        </p>
                        <?php if (count($livres) > 0): ?>
                            <ul class="lista-horarios lista-horarios-vertical">
                                <?php foreach ($livres as $livre): ?>
                                    <li>
                                        <button class="horario-livre" type="button" data-hora="<?php echo e($livre); ?>">
                                            <?php echo e($livre); ?>
                                        </button>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p>Nenhum horário livre para este serviço na data escolhida.</p>
                        <?php endif; ?>
                        <p class="acesso-nota">Clique em um horário para preencher o formulário.</p>
                    </div>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
