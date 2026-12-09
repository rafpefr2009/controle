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
                        <?php $ativo = (int) $servico['ativo'] === 1; ?>
                        <tr>
                            <td>
                                <a class="link-item" href="servico_form.php?id=<?php echo (int) $servico['id']; ?>">
                                    <?php echo e($servico['nome']); ?>
                                </a>
                            </td>
                            <td><?php echo (int) $servico['duracao_min']; ?> min</td>
                            <td>R$ <?php echo e(number_format((float) $servico['valor_padrao'], 2, ',', '.')); ?></td>
                            <td>
                                <span class="etiqueta-status status-<?php echo $ativo ? 'ativo' : 'inativo'; ?>">
                                    <?php echo $ativo ? 'ativo' : 'inativo'; ?>
                                </span>
                            </td>
                            <td class="col-acoes">
                                <div class="acoes">
                                    <a class="btn-icone" href="servico_form.php?id=<?php echo (int) $servico['id']; ?>" title="Editar" aria-label="Editar <?php echo e($servico['nome']); ?>">
                                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                            <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zm2.92 2.33H5v-.92l9.06-9.06.92.92L5.92 19.58zM20.71 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/>
                                        </svg>
                                        <span class="sr-only">Editar</span>
                                    </a>
                                    <form method="post" action="servicos.php">
                                        <?php echo csrf_campo(); ?>
                                        <input type="hidden" name="id" value="<?php echo (int) $servico['id']; ?>">
                                        <?php if ($ativo): ?>
                                            <input type="hidden" name="acao" value="inativar">
                                            <button class="btn-icone btn-icone-perigo" type="submit" title="Inativar" aria-label="Inativar <?php echo e($servico['nome']); ?>">
                                                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                                    <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 2a8 8 0 0 1 6.32 12.9L7.1 5.68A7.96 7.96 0 0 1 12 4zm-8 8c0-1.85.63-3.55 1.68-4.9l11.22 11.22A8 8 0 0 1 4 12z"/>
                                                </svg>
                                                <span class="sr-only">Inativar</span>
                                            </button>
                                        <?php else: ?>
                                            <input type="hidden" name="acao" value="reativar">
                                            <button class="btn-icone" type="submit" title="Reativar" aria-label="Reativar <?php echo e($servico['nome']); ?>">
                                                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                                    <path d="M12 5a7 7 0 1 1-4.95 2.05l1.42 1.42A5 5 0 1 0 12 7v3l4-4-4-4v3z"/>
                                                </svg>
                                                <span class="sr-only">Reativar</span>
                                            </button>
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
