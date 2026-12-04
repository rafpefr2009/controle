<?php
require_once __DIR__ . '/includes/auth.php';

iniciar_sessao();

// Quem já está autenticado vai direto para a home do sistema.
if (usuario_logado() !== null) {
    redirecionar('agenda.php');
}

$erro = '';
$usuario_digitado = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();

    $usuario_digitado = isset($_POST['usuario']) ? trim((string) $_POST['usuario']) : '';
    $senha = isset($_POST['senha']) ? (string) $_POST['senha'] : '';

    if ($usuario_digitado === '' || $senha === '') {
        $erro = 'Informe usuário e senha.';
    } elseif (entrar($usuario_digitado, $senha)) {
        redirecionar('agenda.php');
    } else {
        $erro = 'Usuário ou senha inválidos.';
    }
}

$valor_usuario = $usuario_digitado !== '' ? $usuario_digitado : 'recepcao';

$titulo_pagina = 'Entrar — AgendaSalão';
$menu_tipo = 'publico';
$menu_ativo = 'acesso';
require_once __DIR__ . '/includes/header.php';
?>

<main id="conteudo">
    <div class="login-central">
        <section class="card acesso-cartao" aria-label="Formulário de acesso">
            <div class="card-body">
                <?php if ($erro !== ''): ?>
                    <div class="mensagem-erro" role="alert">
                        <p><?php echo e($erro); ?></p>
                    </div>
                <?php endif; ?>

                <form method="post" action="login.php">
                    <?php echo csrf_campo(); ?>
                    <div class="form-campo">
                        <label class="label-text" for="campo-usuario">Usuário</label>
                        <input class="input" id="campo-usuario" name="usuario" type="text"
                               value="<?php echo e($valor_usuario); ?>" autocomplete="username" autofocus required
                               placeholder="Ex.: recepcao" aria-describedby="ajuda-usuario">
                        <p class="campo-ajuda" id="ajuda-usuario">Use o usuário fornecido pelo salão.</p>
                    </div>
                    <div class="form-campo">
                        <label class="label-text" for="campo-senha">Senha</label>
                        <input class="input" id="campo-senha" name="senha" type="password"
                               autocomplete="current-password" required
                               placeholder="••••••••" aria-describedby="ajuda-senha">
                        <p class="campo-ajuda" id="ajuda-senha">Digite a senha cadastrada para esta usuária.</p>
                    </div>
                    <div class="form-rodape">
                        <button class="btn btn-primario acesso-botao" type="submit">Entrar</button>
                    </div>
                </form>

                <p class="acesso-atalho">Dica: pressione <kbd>Enter</kbd> para entrar.</p>
                <p class="acesso-nota">
                    Demonstração: recepcao / senha123.
                    <a href="index.php#acesso">Voltar ao acesso</a>
                </p>
            </div>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
