<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/consultas.php';
exigir_login();

$id = isset($_POST['id']) ? (int) $_POST['id'] : (isset($_GET['id']) ? (int) $_GET['id'] : 0);
$servico = $id > 0 ? servico_por_id($id) : null;
$nao_encontrado = $id > 0 && $servico === null;
$editando = $servico !== null;

$nome = $editando ? (string) $servico['nome'] : '';
$duracao = $editando ? (string) (int) $servico['duracao_min'] : '';
$valor = $editando ? number_format((float) $servico['valor_padrao'], 2, '.', '') : '';
$erros = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();

    $nome = isset($_POST['nome']) ? trim((string) $_POST['nome']) : '';
    $duracao = isset($_POST['duracao_min']) ? trim((string) $_POST['duracao_min']) : '';
    $valor = isset($_POST['valor_padrao']) ? trim((string) $_POST['valor_padrao']) : '';

    if ($nao_encontrado) {
        $erros[] = 'Serviço não encontrado.';
    }

    if ($nome === '') {
        $erros[] = 'Informe o nome do serviço.';
    }

    if ((int) $duracao <= 0) {
        $erros[] = 'A duração deve ser maior que zero.';
    }

    $valor_numero = valor_para_float($valor);
    if ($valor === '' || !is_numeric(str_replace(',', '.', $valor))) {
        $erros[] = 'Informe um valor padrão válido.';
    } elseif ($valor_numero < 0) {
        $erros[] = 'O valor não pode ser negativo.';
    }

    if (count($erros) === 0) {
        try {
            if ($editando) {
                atualizar_servico($id, $nome, (int) $duracao, $valor_numero);
            } else {
                criar_servico($nome, (int) $duracao, $valor_numero);
            }

            redirecionar('servicos.php?ok=salvo');
        } catch (PDOException $erro) {
            error_log('Falha ao salvar serviço: ' . $erro->getMessage());
            $erros[] = 'Não foi possível salvar o serviço. Tente novamente.';
        }
    }
}

if ($nao_encontrado) {
    $titulo_pagina = 'Serviço não encontrado — AgendaSalão';
} else {
    $titulo_pagina = ($editando ? 'Editar serviço' : 'Novo serviço') . ' — AgendaSalão';
}
$menu_tipo = 'interno';
$menu_ativo = 'servicos';
require_once __DIR__ . '/includes/header.php';
?>

<main id="conteudo" class="conteudo">
    <div class="container">
        <header class="pagina-cabecalho">
            <div>
                <h1><?php echo $editando ? 'Editar serviço' : 'Novo serviço'; ?></h1>
                <p>
                    <?php if ($editando): ?>
                        Atualize a duração e o valor padrão de “<?php echo e($servico['nome']); ?>”.
                    <?php else: ?>
                        Cadastre a duração e o valor padrão do atendimento.
                    <?php endif; ?>
                </p>
            </div>
            <a class="btn btn-secundario" href="servicos.php">Voltar à lista</a>
        </header>

        <?php if ($nao_encontrado): ?>
            <div class="mensagem-erro" role="alert">
                <p>Serviço não encontrado. <a href="servicos.php">Voltar à lista de serviços</a>.</p>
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
            <form class="formulario" method="post" action="servico_form.php" data-validar>
                <?php echo csrf_campo(); ?>
                <?php if ($editando): ?>
                    <input type="hidden" name="id" value="<?php echo (int) $servico['id']; ?>">
                <?php endif; ?>

                <div class="form-campo">
                    <label class="label-text" for="campo-nome">Nome</label>
                    <input class="input" id="campo-nome" name="nome" type="text"
                           value="<?php echo e($nome); ?>" required placeholder="Ex.: Corte feminino">
                </div>

                <div class="form-linha">
                    <div class="form-campo">
                        <label class="label-text" for="campo-duracao">Duração (min)</label>
                        <input class="input" id="campo-duracao" name="duracao_min" type="number"
                               value="<?php echo e($duracao); ?>" min="1" required>
                    </div>
                    <div class="form-campo">
                        <label class="label-text" for="campo-valor-padrao">Valor padrão (R$)</label>
                        <input class="input" id="campo-valor-padrao" name="valor_padrao" type="number"
                               value="<?php echo e($valor); ?>" min="0" step="0.01" required>
                    </div>
                </div>

                <?php if ($editando && (int) $servico['ativo'] !== 1): ?>
                    <p class="campo-ajuda">Este serviço está inativo e não aparece nos formulários de agendamento.</p>
                <?php endif; ?>

                <div class="form-rodape">
                    <button class="btn btn-primario" type="submit">
                        <?php echo $editando ? 'Salvar alterações' : 'Salvar'; ?>
                    </button>
                    <a class="btn btn-secundario" href="servicos.php">Cancelar</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
