<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';
exigir_login();

$status_validos = array('agendado', 'realizado', 'cancelado');

// Lê e valida os filtros. Valores inválidos voltam ao padrão (sem filtro).
$filtros = array(
    'cliente' => isset($_GET['cliente']) ? trim((string) $_GET['cliente']) : '',
    'profissional_id' => isset($_GET['profissional_id']) ? (int) $_GET['profissional_id'] : 0,
    'data_inicial' => '',
    'data_final' => '',
    'status' => isset($_GET['status']) ? (string) $_GET['status'] : '',
);

foreach (array('data_inicial', 'data_final') as $campo_data) {
    $valor = isset($_GET[$campo_data]) ? trim((string) $_GET[$campo_data]) : '';

    if ($valor !== '' && normalizar_data($valor) === $valor) {
        $filtros[$campo_data] = $valor;
    }
}

if (!in_array($filtros['status'], $status_validos, true)) {
    $filtros['status'] = '';
}

// Inverte o período quando o usuário digita as datas trocadas.
if ($filtros['data_inicial'] !== '' && $filtros['data_final'] !== ''
    && $filtros['data_inicial'] > $filtros['data_final']) {
    $troca = $filtros['data_inicial'];
    $filtros['data_inicial'] = $filtros['data_final'];
    $filtros['data_final'] = $troca;
}

$agendamentos = historico_agendamentos($filtros);
$total = count($agendamentos);
$total_realizado = 0.0;

foreach ($agendamentos as $agendamento) {
    if ($agendamento['status'] === 'realizado') {
        $total_realizado += (float) $agendamento['valor'];
    }
}

$profissionais = profissionais_todos();
$profissional_nome = '';
foreach ($profissionais as $profissional) {
    if ((int) $profissional['id'] === $filtros['profissional_id']) {
        $profissional_nome = $profissional['nome'];
        break;
    }
}

$rotulos_status = array(
    'agendado' => 'agendado',
    'realizado' => 'realizado',
    'cancelado' => 'cancelado',
);

// Monta o resumo dos filtros exibido na impressão.
$resumo_partes = array();
if ($filtros['cliente'] !== '') {
    $resumo_partes[] = 'cliente “' . $filtros['cliente'] . '”';
}
if ($profissional_nome !== '') {
    $resumo_partes[] = 'profissional ' . $profissional_nome;
}
if ($filtros['data_inicial'] !== '' && $filtros['data_final'] !== '') {
    $resumo_partes[] = formatar_data($filtros['data_inicial']) . ' a ' . formatar_data($filtros['data_final']);
} elseif ($filtros['data_inicial'] !== '') {
    $resumo_partes[] = 'a partir de ' . formatar_data($filtros['data_inicial']);
} elseif ($filtros['data_final'] !== '') {
    $resumo_partes[] = 'até ' . formatar_data($filtros['data_final']);
}
if ($filtros['status'] !== '') {
    $resumo_partes[] = 'status ' . $filtros['status'];
}
$resumo = count($resumo_partes) > 0
    ? 'Filtros: ' . implode(' · ', $resumo_partes) . '.'
    : 'Filtros: nenhum (todos os atendimentos).';

$titulo_pagina = 'Histórico — AgendaSalão';
$menu_tipo = 'interno';
$menu_ativo = 'historico';
require_once __DIR__ . '/includes/header.php';
?>

<main id="conteudo" class="conteudo">
    <div class="container">
        <header class="pagina-cabecalho">
            <div>
                <h1>Histórico de atendimentos</h1>
                <p>Filtre por cliente, profissional, período ou status.</p>
            </div>
            <button class="btn btn-secundario" type="button" data-imprimir>Exportar PDF</button>
        </header>

        <form class="filtros no-print" method="get" action="historico.php">
            <div class="form-campo">
                <label class="label-text" for="campo-cliente">Cliente</label>
                <input class="input" id="campo-cliente" name="cliente" type="text"
                       value="<?php echo e($filtros['cliente']); ?>" placeholder="Busca parcial">
            </div>
            <div class="form-campo">
                <label class="label-text" for="campo-profissional-filtro">Profissional</label>
                <select class="input" id="campo-profissional-filtro" name="profissional_id">
                    <option value="">Todos</option>
                    <?php foreach ($profissionais as $profissional): ?>
                        <option value="<?php echo (int) $profissional['id']; ?>"<?php echo (int) $profissional['id'] === $filtros['profissional_id'] ? ' selected' : ''; ?>>
                            <?php echo e($profissional['nome']); ?><?php echo (int) $profissional['ativo'] === 1 ? '' : ' (inativo)'; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-campo">
                <label class="label-text" for="campo-data-inicial">Data inicial</label>
                <input class="input" id="campo-data-inicial" name="data_inicial" type="date"
                       value="<?php echo e($filtros['data_inicial']); ?>">
            </div>
            <div class="form-campo">
                <label class="label-text" for="campo-data-final">Data final</label>
                <input class="input" id="campo-data-final" name="data_final" type="date"
                       value="<?php echo e($filtros['data_final']); ?>">
            </div>
            <div class="form-campo">
                <label class="label-text" for="campo-status">Status</label>
                <select class="input" id="campo-status" name="status">
                    <option value="">Todos</option>
                    <?php foreach ($rotulos_status as $valor => $rotulo): ?>
                        <option value="<?php echo e($valor); ?>"<?php echo $filtros['status'] === $valor ? ' selected' : ''; ?>>
                            <?php echo e($rotulo); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filtros-acoes">
                <button class="btn btn-primario" type="submit">Filtrar</button>
                <a class="btn btn-secundario" href="historico.php">Limpar filtros</a>
            </div>
        </form>

        <p class="print-resumo"><?php echo e($resumo); ?></p>
        <p class="campo-ajuda no-print">
            <?php echo (int) $total; ?> agendamento<?php echo $total === 1 ? '' : 's'; ?> encontrado<?php echo $total === 1 ? '' : 's'; ?>
            · total realizado: R$ <?php echo e(number_format($total_realizado, 2, ',', '.')); ?>
        </p>

        <?php if ($total === 0): ?>
            <div class="vazio">
                <h2>Nenhum atendimento encontrado</h2>
                <p>Ajuste os filtros ou limpe a seleção para ver o histórico completo.</p>
            </div>
        <?php else: ?>
            <div class="tabela-container">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th scope="col">Data</th>
                            <th scope="col">Hora</th>
                            <th scope="col">Cliente</th>
                            <th scope="col">Telefone</th>
                            <th scope="col">Profissional</th>
                            <th scope="col">Serviço</th>
                            <th scope="col">Valor</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($agendamentos as $agendamento): ?>
                            <tr>
                                <td><?php echo e(formatar_data($agendamento['data'])); ?></td>
                                <td><?php echo e(substr((string) $agendamento['hora_inicio'], 0, 5)); ?></td>
                                <td><?php echo e($agendamento['cliente_nome']); ?></td>
                                <td>
                                    <?php echo $agendamento['cliente_telefone'] !== null && $agendamento['cliente_telefone'] !== ''
                                        ? e(formatar_telefone($agendamento['cliente_telefone']))
                                        : '—'; ?>
                                </td>
                                <td><?php echo e($agendamento['profissional_nome']); ?></td>
                                <td><?php echo e($agendamento['servico_nome']); ?></td>
                                <td>R$ <?php echo e(number_format((float) $agendamento['valor'], 2, ',', '.')); ?></td>
                                <td><span class="etiqueta-status status-<?php echo e($agendamento['status']); ?>"><?php echo e($agendamento['status']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <p class="campo-ajuda no-print">
            O filtro de status “realizado” mostra o histórico de serviços efetivamente
            concluídos. Atendimentos cancelados permanecem registrados para conferência.
        </p>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
