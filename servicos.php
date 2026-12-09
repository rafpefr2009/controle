<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';
exigir_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();

    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $acao = isset($_POST['acao']) ? (string) $_POST['acao'] : '';

    if ($id > 0 && in_array($acao, array('inativar', 'reativar'), true)) {
        definir_ativo_servico($id, $acao === 'reativar' ? 1 : 0);
        redirecionar('servicos.php?ok=' . ($acao === 'reativar' ? 'reativado' : 'inativado'));
    }

    redirecionar('servicos.php?erro=1');
}

$servicos = servicos_todos();
$total_servicos = count($servicos);
$total_ativos = 0;
foreach ($servicos as $servico) {
    if ((int) $servico['ativo'] === 1) {
        $total_ativos++;
    }
}

$titulo_pagina = 'Serviços — AgendaSalão';
$menu_tipo = 'interno';
$menu_ativo = 'servicos';
require_once __DIR__ . '/includes/header.php';
?>

<main id="conteudo" class="conteudo">
    <div class="container">
        <header class="pagina-cabecalho">
            <div>
                <h1>Serviços</h1>
                <p>
                    <?php echo (int) $total_servicos; ?> serviços cadastrados ·
                    <?php echo (int) $total_ativos; ?> ativos
                </p>
            </div>
            <a class="btn btn-primario" href="servico_form.php">Novo serviço</a>
        </header>

        <?php if (isset($_GET['ok']) && $_GET['ok'] === 'inativado'): ?>
            <div class="mensagem-sucesso" role="status">
                <p>Serviço inativado. Ele deixa de aparecer nos novos agendamentos.</p>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['ok']) && $_GET['ok'] === 'reativado'): ?>
            <div class="mensagem-sucesso" role="status">
                <p>Serviço reativado. Ele volta a aparecer nos novos agendamentos.</p>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['ok']) && $_GET['ok'] === 'salvo'): ?>
            <div class="mensagem-sucesso" role="status">
                <p>Serviço salvo com sucesso.</p>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['erro']) && $_GET['erro'] === '1'): ?>
            <div class="mensagem-erro" role="alert">
                <p>Não foi possível alterar o serviço. Tente novamente.</p>
            </div>
        <?php endif; ?>

        <div class="tabela-container">
            <table class="tabela">
                <thead>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">Duração</th>
                        <th scope="col">Valor</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="col-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($servicos as $servico): ?>
                        <tr>
                            <td><?php echo e($servico['nome']); ?></td>
                            <td><?php echo (int) $servico['duracao_min']; ?> min</td>
                            <td>R$ <?php echo e(number_format((float) $servico['valor_padrao'], 2, ',', '.')); ?></td>
                            <td>
                                <span class="etiqueta-status status-<?php echo (int) $servico['ativo'] === 1 ? 'ativo' : 'inativo'; ?>">
                                    <?php echo (int) $servico['ativo'] === 1 ? 'ativo' : 'inativo'; ?>
                                </span>
                            </td>
                            <td class="col-acoes">
                                <div class="acoes">
                                    <a class="btn btn-secundario btn-pequeno"
                                       href="servico_form.php?id=<?php echo (int) $servico['id']; ?>">Editar</a>
                                    <form method="post" action="servicos.php">
                                        <?php echo csrf_campo(); ?>
                                        <input type="hidden" name="id" value="<?php echo (int) $servico['id']; ?>">
                                        <?php if ((int) $servico['ativo'] === 1): ?>
                                            <input type="hidden" name="acao" value="inativar">
                                            <button class="btn btn-perigo btn-pequeno" type="submit">Inativar</button>
                                        <?php else: ?>
                                            <input type="hidden" name="acao" value="reativar">
                                            <button class="btn btn-secundario btn-pequeno" type="submit">Reativar</button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p class="campo-ajuda">
            Serviços inativados continuam na lista e no histórico, mas não aparecem nos
            formulários de agendamento. Combos têm valor menor que a soma dos serviços avulsos.
        </p>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
