<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';

// Sem cadastro/login não existe ação de agendamento. Guarda a escolha para
// voltar a ela depois do login, em vez de perder data, profissional e hora.
$visitante = (isset($_GET['visitante']) && $_GET['visitante'] === '1') || cliente_logado() === null;
if ($visitante) {
    $escolha = array();
    if (isset($_GET['data'])) {
        $escolha['data'] = normalizar_data($_GET['data']);
    }
    if (isset($_GET['profissional'])) {
        $escolha['profissional'] = (int) $_GET['profissional'];
    }
    if (isset($_GET['hora']) && hora_valida($_GET['hora'])) {
        $escolha['hora'] = trim((string) $_GET['hora']);
    }
    redirecionar('login_cliente.php' . (count($escolha) > 0 ? '?' . http_build_query($escolha) : ''));
}

// Agendamento é uma ação interna: exige cliente autenticado.
exigir_login_cliente();
$cliente = cliente_logado();
$cliente_db = buscar_cliente_por_id($cliente['id']);

if ($cliente_db === null || (int) $cliente_db['ativo'] !== 1) {
    sair();
    redirecionar('login_cliente.php');
}

$ids_visiveis = array();
foreach (clientes_visiveis_ids((int) $cliente_db['id']) as $id_visivel) {
    $ids_visiveis[(int) $id_visivel] = true;
}
$id = isset($_POST['id']) ? (int) $_POST['id'] : (isset($_GET['id']) ? (int) $_GET['id'] : 0);
$agendamento = $id > 0 ? buscar_agendamento($id) : null;
$editando = $agendamento !== null
    && $agendamento['cliente_id'] !== null
    && isset($ids_visiveis[(int) $agendamento['cliente_id']]);
$nao_encontrado = $id > 0 && !$editando;
if ($nao_encontrado) {
    $agendamento = null;
}

// Ao editar, o titular original é preservado: ele pode ser um dependente do responsável logado.
$titular_id = $editando ? (int) $agendamento['cliente_id'] : (int) $cliente_db['id'];
$titular_nome = $editando ? (string) $agendamento['cliente_nome'] : (string) $cliente_db['nome'];
$titular_telefone = $editando ? (string) $agendamento['cliente_telefone'] : (string) $cliente_db['telefone'];

$profissionais = profissionais_ativos();
$servicos = servicos_ativos();

$data = normalizar_data(isset($_POST['data']) ? $_POST['data'] : (isset($_GET['data']) ? $_GET['data'] : ($editando ? (string) $agendamento['data'] : data_referencia())));

$profissional_padrao = 0;
if ($cliente_db['profissional_preferido_id'] !== null) {
    $profissional_padrao = (int) $cliente_db['profissional_preferido_id'];
}
if ($editando && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $profissional_padrao = (int) $agendamento['profissional_id'];
}

$profissional_id = isset($_POST['profissional_id'])
    ? (int) $_POST['profissional_id']
    : (isset($_GET['profissional']) ? (int) $_GET['profissional'] : $profissional_padrao);
$servico_id = isset($_POST['servico_id'])
    ? (int) $_POST['servico_id']
    : (isset($_GET['servico']) ? (int) $_GET['servico'] : ($editando && $_SERVER['REQUEST_METHOD'] !== 'POST' ? (int) $agendamento['servico_id'] : 0));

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
$hora_informada = isset($_POST['hora_inicio'])
    ? trim((string) $_POST['hora_inicio'])
    : (isset($_GET['hora']) ? trim((string) $_GET['hora']) : ($editando && $_SERVER['REQUEST_METHOD'] !== 'POST' ? substr((string) $agendamento['hora_inicio'], 0, 5) : ''));
$observacoes = isset($_POST['observacoes']) ? trim((string) $_POST['observacoes']) : ($editando && $_SERVER['REQUEST_METHOD'] !== 'POST' ? (string) ($agendamento['observacoes'] ?? '') : '');
$hora = $hora_informada;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();

    if ($nao_encontrado) {
        $erros[] = 'Agendamento não encontrado.';
    }

    if ($editando && (string) $agendamento['status'] !== 'agendado') {
        $erros[] = 'Somente agendamentos com status "agendado" podem ser editados.';
    }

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
            $dados = array(
                'cliente_id' => $titular_id,
                'cliente_nome' => $titular_nome,
                'cliente_telefone' => $titular_telefone,
                'profissional_id' => $profissional_id,
                'servico_id' => $servico_id,
                'data' => $data,
                'hora_inicio' => $hora,
                'duracao_min' => $duracao,
                'valor' => $valor,
                'observacoes' => $observacoes,
                'criado_por_usuario_id' => null,
            );

            if ($editando) {
                $resultado = atualizar_agendamento($id, $dados);
                if ($resultado['ok']) {
                    redirecionar('agenda_cliente.php?data=' . urlencode($data) . '&atualizado=1');
                }
            } else {
                $resultado = criar_agendamento($dados);
                if ($resultado['ok']) {
                    redirecionar('agenda_cliente.php?data=' . urlencode($data) . '&agendado=1');
                }
            }

            $erros[] = 'Conflito de horário: já existe atendimento que sobrepõe ou encosta nesse intervalo. Escolha um dos horários livres.';
        } catch (PDOException $erro) {
            error_log('Falha ao salvar agendamento do cliente: ' . $erro->getMessage());
            $erros[] = 'Não foi possível salvar o agendamento. Tente novamente.';
        }
    }
}

$agendamentos = agendamentos_do_dia($data);
$livres = $profissional_id > 0 && $duracao > 0
    ? horarios_livres($agendamentos, $profissional_id, $duracao, $editando ? $id : 0)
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

$titulo_pagina = ($editando ? 'Editar agendamento' : 'Novo agendamento') . ' — AgendaSalão';
$menu_tipo = 'cliente';
$menu_ativo = 'agendamento';
require_once __DIR__ . '/includes/header.php';
?>

<main id="conteudo" class="conteudo">
    <div class="container">
        <header class="pagina-cabecalho">
            <div>
                <h1><?php echo $editando ? 'Editar agendamento' : 'Novo agendamento'; ?></h1>
                <p><?php echo e(data_exibicao($data)); ?> · escolha um horário livre para confirmar.</p>
            </div>
            <a class="btn btn-secundario" href="<?php echo e($voltar); ?>">Voltar à agenda</a>
        </header>

        <?php if ($nao_encontrado): ?>
            <div class="mensagem-erro" role="alert">
                <p>Agendamento não encontrado. <a href="agenda_cliente.php">Voltar à agenda</a>.</p>
            </div>
        <?php endif; ?>

        <?php if (count($erros) > 0): ?>
            <div class="mensagem-erro" role="alert">
                <?php foreach ($erros as $erro): ?>
                    <p><?php echo e($erro); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!$nao_encontrado): ?>
            <form class="filtros" method="get" action="agendamento_cliente.php">
                <?php if ($editando): ?>
                    <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
                <?php endif; ?>
                <div class="form-campo">
                    <label class="label-text" for="filtro-data">Data</label>
                    <input class="input" id="filtro-data" name="data" type="date" value="<?php echo e($data); ?>">
                </div>
                <div class="form-campo">
                    <label class="label-text" for="filtro-profissional">Profissional</label>
                    <select class="input" id="filtro-profissional" name="profissional">
                        <?php foreach ($profissionais as $profissional): ?>
                            <option value="<?php echo (int) $profissional['id']; ?>"<?php echo (int) $profissional['id'] === $profissional_id ? ' selected' : ''; ?>>
                                <?php echo e($profissional['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-campo">
                    <label class="label-text" for="filtro-servico">Serviço</label>
                    <select class="input" id="filtro-servico" name="servico">
                        <?php foreach ($servicos as $opcao): ?>
                            <option value="<?php echo (int) $opcao['id']; ?>"<?php echo (int) $opcao['id'] === $servico_id ? ' selected' : ''; ?>>
                                <?php echo e($opcao['nome'] . ' · ' . (int) $opcao['duracao_min'] . ' min'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filtros-acoes">
                    <button class="btn btn-secundario btn-pequeno" type="submit">Atualizar horários</button>
                </div>
            </form>

            <div class="cliente-agendamento-grade">
                <form class="formulario" method="post" action="agendamento_cliente.php" data-validar>
                    <?php echo csrf_campo(); ?>
                    <?php if ($editando): ?>
                        <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
                    <?php endif; ?>
                    <input type="hidden" name="data" value="<?php echo e($data); ?>">

                    <div class="form-linha">
                        <div class="form-campo">
                            <label class="label-text" for="campo-cliente-cliente">Cliente</label>
                            <input class="input" id="campo-cliente-cliente" name="cliente" type="text"
                                   value="<?php echo e($titular_nome); ?>" readonly aria-describedby="ajuda-cliente-cliente">
                            <p class="campo-ajuda" id="ajuda-cliente-cliente">
                                <?php echo $editando && $titular_id !== (int) $cliente_db['id']
                                    ? 'Titular do agendamento mantido na edição.'
                                    : 'Seu cadastro foi identificado automaticamente.'; ?>
                            </p>
                        </div>
                        <div class="form-campo">
                            <label class="label-text" for="campo-telefone-cliente">Telefone</label>
                            <input class="input" id="campo-telefone-cliente" name="telefone" type="tel"
                                   value="<?php echo e(formatar_telefone($titular_telefone)); ?>" readonly>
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
                        <button class="btn btn-primario" type="submit"><?php echo $editando ? 'Salvar alterações' : 'Confirmar agendamento'; ?></button>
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
                    </div>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
