<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';
exigir_login();

$usuario = usuario_logado();
$id = isset($_POST['id']) ? (int) $_POST['id'] : (isset($_GET['id']) ? (int) $_GET['id'] : 0);
$agendamento = $id > 0 ? buscar_agendamento($id) : null;
$nao_encontrado = $id > 0 && $agendamento === null;
$editando = $agendamento !== null;

$data_padrao = normalizar_data(isset($_GET['data']) ? $_GET['data'] : data_referencia());
$servico_padrao_id = isset($_GET['servico']) ? (int) $_GET['servico'] : 0;
$profissional_padrao = isset($_GET['profissional']) ? (int) $_GET['profissional'] : 0;

$valores = array(
    'id' => $editando ? (int) $agendamento['id'] : 0,
    'cliente_nome' => $editando ? (string) $agendamento['cliente_nome'] : '',
    'cliente_telefone' => $editando ? (string) $agendamento['cliente_telefone'] : '',
    'profissional_id' => $editando ? (int) $agendamento['profissional_id'] : $profissional_padrao,
    'servico_id' => $editando ? (int) $agendamento['servico_id'] : $servico_padrao_id,
    'data' => $editando ? (string) $agendamento['data'] : $data_padrao,
    'hora_inicio' => $editando ? substr((string) $agendamento['hora_inicio'], 0, 5) : '',
    'duracao_min' => $editando ? (int) $agendamento['duracao_min'] : 0,
    'valor' => $editando ? number_format((float) $agendamento['valor'], 2, '.', '') : '',
    'observacoes' => $editando && $agendamento['observacoes'] !== null ? (string) $agendamento['observacoes'] : '',
);

$erros = array();
$aviso_telefone = '';
$conflito = false;

// Ao criar, usa o primeiro serviço ativo e o primeiro profissional ativo como padrão.
if (!$editando) {
    $servicos_ativos = servicos_ativos();
    $profissionais_ativos = profissionais_ativos();

    if ($valores['servico_id'] <= 0 && count($servicos_ativos) > 0) {
        $valores['servico_id'] = (int) $servicos_ativos[0]['id'];
    }
    if ($valores['profissional_id'] <= 0 && count($profissionais_ativos) > 0) {
        $valores['profissional_id'] = (int) $profissionais_ativos[0]['id'];
    }

    $servico_inicial = $valores['servico_id'] > 0 ? servico_por_id($valores['servico_id']) : null;
    if ($servico_inicial !== null && (int) $servico_inicial['ativo'] === 1) {
        $valores['duracao_min'] = (int) $servico_inicial['duracao_min'];
        $valores['valor'] = number_format((float) $servico_inicial['valor_padrao'], 2, '.', '');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();

    $valores['cliente_nome'] = isset($_POST['cliente_nome']) ? trim((string) $_POST['cliente_nome']) : '';
    $valores['cliente_telefone'] = isset($_POST['cliente_telefone']) ? trim((string) $_POST['cliente_telefone']) : '';
    $valores['profissional_id'] = isset($_POST['profissional_id']) ? (int) $_POST['profissional_id'] : 0;
    $valores['servico_id'] = isset($_POST['servico_id']) ? (int) $_POST['servico_id'] : 0;
    $valores['data'] = isset($_POST['data']) ? trim((string) $_POST['data']) : '';
    $valores['hora_inicio'] = isset($_POST['hora_inicio']) ? trim((string) $_POST['hora_inicio']) : '';
    $valores['duracao_min'] = isset($_POST['duracao_min']) ? (int) $_POST['duracao_min'] : 0;
    $valores['valor'] = isset($_POST['valor']) ? trim((string) $_POST['valor']) : '';
    $valores['observacoes'] = isset($_POST['observacoes']) ? trim((string) $_POST['observacoes']) : '';

    if ($nao_encontrado) {
        $erros[] = 'Agendamento não encontrado.';
    }

    if (strlen($valores['cliente_nome']) < 3) {
        $erros[] = 'Informe o nome da cliente (mínimo de 3 caracteres).';
    }

    if ($valores['cliente_telefone'] !== '' && !telefone_valido($valores['cliente_telefone'])) {
        $erros[] = 'Informe um telefone válido com DDD ou deixe o campo vazio.';
    }

    $profissional = profissional_por_id($valores['profissional_id']);
    if ($profissional === null) {
        $erros[] = 'Escolha um profissional válido.';
    } elseif ((int) $profissional['ativo'] !== 1
        && (!$editando || (int) $agendamento['profissional_id'] !== (int) $profissional['id'])) {
        $erros[] = 'O profissional escolhido está inativo.';
    }

    $servico = servico_por_id($valores['servico_id']);
    if ($servico === null) {
        $erros[] = 'Escolha um serviço válido.';
    } elseif ((int) $servico['ativo'] !== 1
        && (!$editando || (int) $agendamento['servico_id'] !== (int) $servico['id'])) {
        $erros[] = 'O serviço escolhido está inativo.';
    }

    if ($valores['data'] === '' || normalizar_data($valores['data']) !== $valores['data']) {
        $erros[] = 'Informe uma data válida.';
    }

    if (!hora_valida($valores['hora_inicio'])) {
        $erros[] = 'Informe um horário de início válido.';
    } elseif (hora_para_minutos($valores['hora_inicio']) % INTERVALO_MINUTOS !== 0) {
        $erros[] = 'Escolha um horário em intervalos de 30 minutos.';
    }

    if ($valores['duracao_min'] <= 0) {
        $erros[] = 'A duração deve ser maior que zero.';
    }

    $valor_texto = str_replace(',', '.', $valores['valor']);
    if ($valor_texto === '' || !is_numeric($valor_texto)) {
        $erros[] = 'Informe um valor válido.';
    } elseif ((float) $valor_texto < 0) {
        $erros[] = 'O valor não pode ser negativo.';
    }

    if (count($erros) === 0) {
        $erro_expediente = validar_expediente($valores['hora_inicio'], $valores['duracao_min']);
        if ($erro_expediente !== '') {
            $erros[] = $erro_expediente;
        }
    }

    if (count($erros) === 0) {
        $telefone_digitos = normalizar_telefone($valores['cliente_telefone']);
        $candidatos = $telefone_digitos !== '' ? clientes_por_telefone($telefone_digitos) : array();
        $cliente_id = null;

        if (count($candidatos) === 1) {
            $cliente_id = (int) $candidatos[0]['id'];
            $aviso_telefone = 'Telefone encontrado no cadastro de ' . $candidatos[0]['nome']
                . '. O atendimento será vinculado a essa cliente.';
        } elseif (count($candidatos) > 1) {
            $aviso_telefone = 'Há mais de uma cliente com esse telefone. O atendimento ficará sem vínculo; confira o cadastro.';
        }

        if ($editando && $cliente_id === null && $agendamento['cliente_id'] !== null) {
            $telefone_original = normalizar_telefone((string) $agendamento['cliente_telefone']);
            if ($telefone_original === $telefone_digitos) {
                $cliente_id = (int) $agendamento['cliente_id'];
            }
        }

        $dados = array(
            'cliente_id' => $cliente_id,
            'cliente_nome' => $valores['cliente_nome'],
            'cliente_telefone' => $telefone_digitos,
            'profissional_id' => $valores['profissional_id'],
            'servico_id' => $valores['servico_id'],
            'data' => $valores['data'],
            'hora_inicio' => $valores['hora_inicio'],
            'duracao_min' => $valores['duracao_min'],
            'valor' => (float) $valor_texto,
            'observacoes' => $valores['observacoes'],
            'criado_por_usuario_id' => (int) $usuario['id'],
        );

        try {
            if ($editando) {
                $resultado = atualizar_agendamento($id, $dados);
            } else {
                $resultado = criar_agendamento($dados);
            }

            if ($resultado['ok']) {
                $aviso_link = '';
                if ($aviso_telefone !== '') {
                    $aviso_link = $cliente_id !== null ? '&aviso=vinculado' : '&aviso=telefone-multiplo';
                }

                if ($editando) {
                    redirecionar('agenda.php?data=' . urlencode($valores['data']) . '&atualizado=1' . $aviso_link);
                }
                redirecionar('agenda.php?data=' . urlencode($valores['data']) . '&agendado=1' . $aviso_link);
            }

            $conflito = true;
            $erros[] = 'Conflito de horário: o profissional já tem atendimento que sobrepõe ou encosta nesse intervalo.';
        } catch (PDOException $erro) {
            error_log('Falha ao salvar agendamento: ' . $erro->getMessage());
            $erros[] = 'Não foi possível salvar o agendamento. Tente novamente.';
        }
    }
}

$profissionais_form = profissionais_para_formulario($valores['profissional_id']);
$servicos_form = servicos_para_formulario($valores['servico_id']);

$livres = array();
if ($valores['profissional_id'] > 0 && $valores['duracao_min'] > 0) {
    $livres = horarios_livres(
        agendamentos_do_dia($valores['data']),
        $valores['profissional_id'],
        $valores['duracao_min'],
        $editando ? $id : 0
    );
}

// Sugere o primeiro horário livre ao criar, se nenhum foi informado.
if (!$editando && $valores['hora_inicio'] === '' && count($livres) > 0) {
    $valores['hora_inicio'] = $livres[0];
}

$data_link = urlencode($valores['data']);
$voltar = 'agenda.php?data=' . $data_link;
$profissional_nome = '';
foreach ($profissionais_form as $profissional) {
    if ((int) $profissional['id'] === (int) $valores['profissional_id']) {
        $profissional_nome = $profissional['nome'];
        break;
    }
}

$titulo_pagina = ($editando ? 'Editar agendamento' : 'Novo agendamento') . ' — AgendaSalão';
$menu_tipo = 'interno';
$menu_ativo = 'agenda';
require_once __DIR__ . '/includes/header.php';
?>

<main id="conteudo" class="conteudo">
    <div class="container">
        <header class="pagina-cabecalho">
            <div>
                <h1><?php echo $editando ? 'Editar agendamento' : 'Novo agendamento'; ?></h1>
                <p>
                    <?php echo e(data_exibicao($valores['data'])); ?>
                    <?php if ($editando): ?>
                        · status atual: <strong><?php echo e($agendamento['status']); ?></strong>
                    <?php endif; ?>
                </p>
            </div>
            <a class="btn btn-secundario" href="<?php echo e($voltar); ?>">Voltar à agenda</a>
        </header>

        <?php if ($nao_encontrado): ?>
            <div class="mensagem-erro" role="alert">
                <p>Agendamento não encontrado. <a href="agenda.php">Voltar à agenda</a>.</p>
            </div>
        <?php endif; ?>

        <?php if (count($erros) > 0): ?>
            <div class="mensagem-erro" role="alert">
                <?php foreach ($erros as $erro): ?>
                    <p><?php echo e($erro); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($aviso_telefone !== ''): ?>
            <div class="mensagem-aviso" role="note">
                <p><?php echo e($aviso_telefone); ?></p>
            </div>
        <?php endif; ?>

        <?php if ($conflito): ?>
            <div class="mensagem-aviso" role="note">
                <p>Horários livres para <?php echo e($profissional_nome); ?> com duração de <?php echo (int) $valores['duracao_min']; ?> min:</p>
                <?php if (count($livres) > 0): ?>
                    <ul class="lista-horarios">
                        <?php foreach ($livres as $hora): ?>
                            <li><button class="horario-livre" type="button" data-hora="<?php echo e($hora); ?>"><?php echo e($hora); ?></button></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>Nenhum horário livre para essa duração nesta data.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!$nao_encontrado): ?>
            <div class="cliente-agendamento-grade">
                <form class="formulario" method="post" action="agendamento_form.php" data-validar>
                    <?php echo csrf_campo(); ?>
                    <?php if ($editando): ?>
                        <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
                    <?php endif; ?>

                    <div class="form-linha">
                        <div class="form-campo">
                            <label class="label-text" for="campo-cliente">Cliente</label>
                            <input class="input" id="campo-cliente" name="cliente_nome" type="text"
                                   value="<?php echo e($valores['cliente_nome']); ?>" required minlength="3"
                                   data-mensagem-curta="Informe o nome da cliente."
                                   placeholder="Nome da cliente">
                        </div>
                        <div class="form-campo">
                            <label class="label-text" for="campo-telefone">Telefone</label>
                            <input class="input" id="campo-telefone" name="cliente_telefone" type="text"
                                   value="<?php echo e($valores['cliente_telefone']); ?>"
                                   placeholder="Ex.: (11) 99999-0000">
                        </div>
                    </div>

                    <div class="form-linha">
                        <div class="form-campo">
                            <label class="label-text" for="campo-profissional">Profissional</label>
                            <select class="input" id="campo-profissional" name="profissional_id" required>
                                <?php foreach ($profissionais_form as $profissional): ?>
                                    <option value="<?php echo (int) $profissional['id']; ?>"<?php echo (int) $profissional['id'] === (int) $valores['profissional_id'] ? ' selected' : ''; ?>>
                                        <?php echo e($profissional['nome']); ?><?php echo (int) $profissional['ativo'] === 1 ? '' : ' (inativo)'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-campo">
                            <label class="label-text" for="campoServico">Serviço</label>
                            <select class="input" id="campoServico" name="servico_id" required>
                                <?php foreach ($servicos_form as $opcao): ?>
                                    <option value="<?php echo (int) $opcao['id']; ?>"
                                            data-duracao="<?php echo (int) $opcao['duracao_min']; ?>"
                                            data-valor="<?php echo e(number_format((float) $opcao['valor_padrao'], 2, '.', '')); ?>"<?php echo (int) $opcao['id'] === (int) $valores['servico_id'] ? ' selected' : ''; ?>>
                                        <?php echo e($opcao['nome'] . ' · ' . (int) $opcao['duracao_min'] . ' min · R$ ' . number_format((float) $opcao['valor_padrao'], 2, ',', '.')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="campo-ajuda">Duração e valor são preenchidos automaticamente.</p>
                        </div>
                    </div>

                    <div class="form-linha">
                        <div class="form-campo">
                            <label class="label-text" for="campo-data">Data</label>
                            <input class="input" id="campo-data" name="data" type="date"
                                   value="<?php echo e($valores['data']); ?>" required>
                        </div>
                        <div class="form-campo">
                            <label class="label-text" for="campoHoraInicio">Hora de início</label>
                            <input class="input" id="campoHoraInicio" name="hora_inicio" type="time"
                                   value="<?php echo e($valores['hora_inicio']); ?>" step="1800" required
                                   data-regra="expediente" data-depende-de="campoDuracao"
                                   data-mensagem-passo="Escolha um horário em intervalos de 30 minutos.">
                        </div>
                    </div>

                    <div class="form-linha">
                        <div class="form-campo">
                            <label class="label-text" for="campoDuracao">Duração (min)</label>
                            <input class="input" id="campoDuracao" name="duracao_min" type="number"
                                   value="<?php echo (int) $valores['duracao_min']; ?>" min="1" required>
                        </div>
                        <div class="form-campo">
                            <label class="label-text" for="campoValor">Valor (R$)</label>
                            <input class="input" id="campoValor" name="valor" type="number"
                                   value="<?php echo e($valores['valor']); ?>" min="0" step="0.01" required>
                        </div>
                    </div>

                    <div class="form-campo">
                        <label class="label-text" for="campo-observacoes">Observações</label>
                        <textarea class="input" id="campo-observacoes" name="observacoes" rows="3"
                                  placeholder="Ex.: cliente prefere ser atendida pela Ana"><?php echo e($valores['observacoes']); ?></textarea>
                    </div>

                    <div class="form-rodape">
                        <button class="btn btn-primario" type="submit">Salvar</button>
                        <a class="btn btn-secundario" href="<?php echo e($voltar); ?>">Cancelar</a>
                    </div>
                </form>

                <aside class="card cliente-livres" aria-labelledby="titulo-livres">
                    <div class="card-body">
                        <h2 id="titulo-livres">Horários livres</h2>
                        <p>
                            Profissional: <strong><?php echo e($profissional_nome !== '' ? $profissional_nome : '—'); ?></strong>
                            · duração: <strong><?php echo (int) $valores['duracao_min']; ?> min</strong>
                        </p>
                        <p>O atendimento precisa terminar até 12:00 ou começar às 14:00. Horários que encostam em outro atendimento ficam ocupados.</p>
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
                            <p>Nenhum horário livre para esta duração na data escolhida.</p>
                        <?php endif; ?>
                        <p class="acesso-nota">Clique em um horário para preencher o formulário.</p>

                        <?php if ($editando && $agendamento['status'] === 'agendado'): ?>
                            <hr>
                            <h3>Alterar status</h3>
                            <div class="acoes">
                                <form method="post" action="agendamento_acao.php">
                                    <?php echo csrf_campo(); ?>
                                    <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
                                    <input type="hidden" name="data" value="<?php echo e($valores['data']); ?>">
                                    <input type="hidden" name="acao" value="realizar">
                                    <button class="btn btn-secundario btn-pequeno" type="submit">Marcar como realizado</button>
                                </form>
                                <form method="post" action="agendamento_acao.php">
                                    <?php echo csrf_campo(); ?>
                                    <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
                                    <input type="hidden" name="data" value="<?php echo e($valores['data']); ?>">
                                    <input type="hidden" name="acao" value="cancelar">
                                    <button class="btn btn-perigo btn-pequeno" type="submit">Cancelar atendimento</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
